<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AccountAdministration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->owner()->create());
    }

    private function events(string $query = ''): LengthAwarePaginator
    {
        return $this->get('/owner/audit-log'.$query)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->viewData('events');
    }

    public function test_owner_reads_twenty_events_per_page_in_stable_chronological_order(): void
    {
        $logs = AuditLog::factory()->count(23)->create(['created_at' => '2026-11-14 09:00:00']);
        $laterIdWithOlderTime = AuditLog::factory()->create(['created_at' => '2026-11-13 09:00:00']);
        $events = $this->events('?per_page=10000&sort=actor_username&include=password');
        $this->assertSame(24, $events->total());
        $this->assertCount(20, $events);
        $this->assertSame(array_reverse($logs->pluck('id')->slice(3)->all()), array_column($events->items(), 'id'));
        $next = $events->nextPageUrl();
        $this->assertStringNotContainsString('per_page', $next);
        $this->assertStringNotContainsString('include', $next);
        $last = $this->events('?page=2');
        $this->assertSame([$logs[2]->id, $logs[1]->id, $logs[0]->id, $laterIdWithOlderTime->id], array_column($last->items(), 'id'));
        $oversizedPage = $this->events('?page=9223372036854775807');
        $this->assertSame(2, $oversizedPage->currentPage());
        $this->assertCount(4, $oversizedPage);
    }

    public function test_action_actor_and_dates_combine_and_survive_pagination(): void
    {
        AuditLog::factory()->count(21)->create(['actor_username' => 'staf.lama', 'actor_role' => 'staf', 'action' => AuditAction::CustomerBlocked, 'created_at' => '2026-11-14 04:00:00']);
        AuditLog::factory()->create(['actor_username' => 'staf.lama', 'action' => AuditAction::CustomerUnblocked, 'created_at' => '2026-11-14 04:00:00']);
        AuditLog::factory()->create(['actor_username' => 'staf.lain', 'action' => AuditAction::CustomerBlocked, 'created_at' => '2026-11-14 04:00:00']);
        AuditLog::factory()->create(['actor_username' => 'staf.lama', 'action' => AuditAction::CustomerBlocked, 'created_at' => '2026-11-13 16:59:59']);
        $query = '?'.http_build_query(['actor' => 'lama', 'action' => 'customer.blocked', 'from' => '2026-11-14', 'until' => '2026-11-14']);
        $events = $this->events($query);
        $this->assertSame(21, $events->total());
        $this->assertCount(20, $events);
        foreach (['actor=lama', 'action=customer.blocked', 'from=2026-11-14', 'until=2026-11-14'] as $part) {
            $this->assertStringContainsString($part, $events->nextPageUrl());
        }
        $page2 = $this->events($query.'&page=2');
        $this->assertCount(1, $page2);
        $this->assertSame(21, $page2->total());
    }

    public function test_dates_include_both_boundaries_of_a_wib_day_without_adjacent_days(): void
    {
        $before = AuditLog::factory()->create(['created_at' => '2026-11-13 16:59:59']);
        $start = AuditLog::factory()->create(['created_at' => '2026-11-13 17:00:00']);
        $end = AuditLog::factory()->create(['created_at' => '2026-11-14 16:59:59']);
        $after = AuditLog::factory()->create(['created_at' => '2026-11-14 17:00:00']);
        $events = $this->events('?from=2026-11-14&until=2026-11-14');
        $this->assertSame([$end->id, $start->id], array_column($events->items(), 'id'));
        $this->assertSame('14/11/2026 00:00:00 WIB', $events[1]['time']);
        $this->assertSame('14/11/2026 23:59:59 WIB', $events[0]['time']);
        $this->assertSame('2026-11-14T00:00:00+07:00', $events[1]['time_iso']);
        $this->assertSame([$end->id, $start->id, $before->id], array_column($this->events('?until=2026-11-14')->items(), 'id'));
        $this->assertSame([$after->id, $end->id, $start->id], array_column($this->events('?from=2026-11-14')->items(), 'id'));
    }

    public static function literalActors(): array
    {
        return [['%'], ['_'], ['!'], ['0'], ["' OR 1=1 --"]];
    }

    #[DataProvider('literalActors')]
    public function test_actor_search_treats_sql_wildcards_and_markup_as_literal_text(string $actor): void
    {
        $match = AuditLog::factory()->create(['actor_username' => $actor]);
        AuditLog::factory()->create(['actor_username' => 'unrelated.user']);
        $events = $this->events('?'.http_build_query(['actor' => $actor]));
        $this->assertSame([$match->id], array_column($events->items(), 'id'));
        $this->get('/owner/audit-log?'.http_build_query(['actor' => $actor]))->assertSee('Reset filter');
    }

    public function test_empty_history_and_empty_filtered_results_explain_next_step(): void
    {
        $this->get('/owner/audit-log')->assertOk()->assertSee('Belum ada aktivitas tercatat.')->assertDontSee('Tidak ada peristiwa yang cocok.');
        $this->get('/owner/audit-log?actor=0')->assertOk()->assertSee('Tidak ada peristiwa yang cocok.')->assertSee('Reset filter');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_deleted_actor_and_target_keep_original_snapshot_and_role(): void
    {
        $staff = User::factory()->staf()->create(['username' => 'staf.dihapus']);
        $log = AuditLog::factory()->create(['actor_id' => $staff->id, 'actor_username' => 'staf.dihapus', 'actor_role' => 'staf',
            'action' => AuditAction::StaffCreated, 'target_id' => (string) $staff->id, 'target_label' => 'sasaran.lama']);
        $staff->full_name = 'Nama baru';
        $staff->username = 'username.baru';
        $staff->save();
        app(AccountAdministration::class)->deleteStaff(auth()->user(), $staff, 'username.baru', '127.0.0.1');
        $this->assertNull($log->fresh()->actor_id);
        $this->get('/owner/audit-log/'.$log->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('staf.dihapus')->assertSee('Staf')->assertSee('sasaran.lama')->assertDontSee('username.baru')->assertDontSee('Nama baru');
        $this->assertSame([$log->id], array_column($this->events('?actor=staf.dihapus')->items(), 'id'));
    }

    public function test_reader_does_not_create_or_change_audit_entries(): void
    {
        $log = AuditLog::factory()->create(['ip_address' => '2001:db8::1']);
        $snapshot = $log->fresh()->getRawOriginal();
        $this->events();
        $this->get('/owner/audit-log/'.$log->id)->assertOk()->assertSee('2001:db8::1');
        $this->assertSame($snapshot, $log->fresh()->getRawOriginal());
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_seed_and_login_attempt_have_clear_distinct_actor_context(): void
    {
        $system = AuditLog::factory()->create(['actor_username' => 'sistem', 'actor_role' => 'sistem']);
        $attempt = AuditLog::factory()->create(['actor_username' => '', 'actor_role' => 'pengunjung', 'action' => AuditAction::LoginFailed,
            'target_label' => null, 'target_id' => null, 'target_type' => null, 'metadata' => ['reason' => 'rate_limited']]);
        $this->get('/owner/audit-log/'.$system->id)->assertOk()->assertSee('Sistem')->assertSee('Tidak tercatat')->assertSee('Tidak ada rincian tambahan.');
        $this->get('/owner/audit-log/'.$attempt->id)->assertOk()->assertSee('Pengunjung')->assertSee('Tidak diisi')->assertSee('Tanpa sasaran khusus')
            ->assertSee('Batas percobaan login terlampaui')->assertSee('bukan identitas pelaku yang sudah diverifikasi');
    }

    public function test_supported_date_extremes_do_not_fail_database_queries(): void
    {
        AuditLog::factory()->create();
        $this->assertSame(1, $this->events('?from=1000-01-01&until=9999-12-31')->total());
    }
}
