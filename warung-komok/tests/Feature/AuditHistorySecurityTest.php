<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditHistorySecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function deniedReaders(): array
    {
        return [['guest'], ['pembeli'], ['staf'], ['locked-owner']];
    }

    #[DataProvider('deniedReaders')]
    public function test_history_and_details_require_active_owner(string $role): void
    {
        $log = AuditLog::factory()->create(['target_label' => 'private-audit-target']);
        if ($role !== 'guest') {
            $actor = match ($role) {
                'staf' => User::factory()->staf()->create(),
                'locked-owner' => User::factory()->owner()->locked()->create(),
                default => User::factory()->create(),
            };
            $this->actingAs($actor);
            $this->assertFalse(Gate::forUser($actor)->allows('viewAny', AuditLog::class));
            $this->assertFalse(Gate::forUser($actor)->allows('view', $log));
        }
        foreach (['/owner/audit-log', '/owner/audit-log/'.$log->id] as $path) {
            $response = $this->get($path)->assertDontSee('private-audit-target');
            if (in_array($role, ['guest', 'locked-owner'], true)) {
                $response->assertRedirect(route('login'));
            } else {
                $response->assertForbidden();
            }
        }
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public static function invalidFilters(): array
    {
        return [
            [['actor' => ['unexpected']], 'actor'], [['actor' => str_repeat('a', 31)], 'actor'],
            [['action' => ['login.failed']], 'action'], [['action' => "' OR 1=1 --"], 'action'], [['action' => 'unknown.action'], 'action'],
            [['from' => ['2026-11-14']], 'from'], [['from' => '2026-02-30'], 'from'], [['from' => '14/11/2026'], 'from'],
            [['from' => '2026-11-14 00:00:00'], 'from'], [['from' => '0999-01-01'], 'from'],
            [['until' => ['2026-11-14']], 'until'], [['until' => '2026-13-01'], 'until'], [['until' => '10000-01-01'], 'until'],
            [['from' => '2026-11-14', 'until' => '2026-11-13'], 'until'],
            [['page' => -1], 'page'], [['page' => 0], 'page'], [['page' => '1.5'], 'page'], [['page' => ['1']], 'page'],
            [['page' => '999999999999999999999999999999'], 'page'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_bad_filters_redirect_to_clean_list_without_redirect_loop(array $filters, string $field): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $response = $this->get('/owner/audit-log?'.http_build_query($filters))->assertRedirect(route('owner.audit.index'))->assertSessionHasErrors($field);
        $this->followRedirects($response)->assertOk();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_validation_errors_can_be_requested_as_json_without_returning_audit_data(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        AuditLog::factory()->create(['target_label' => 'hidden-in-invalid-response']);
        $this->getJson('/owner/audit-log?action=invalid')->assertUnprocessable()->assertJsonValidationErrors('action')->assertDontSee('hidden-in-invalid-response');
    }

    public function test_saved_markup_is_escaped_in_all_audit_text_fields_and_filters(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $payload = '<script>alert(1)</script>';
        $log = AuditLog::factory()->create(['actor_username' => $payload, 'target_label' => $payload, 'target_id' => $payload,
            'target_type' => 'user', 'action' => AuditAction::CustomerBlocked, 'metadata' => ['reason' => $payload]]);
        foreach (['/owner/audit-log', '/owner/audit-log/'.$log->id, '/owner/audit-log?'.http_build_query(['actor' => $payload])] as $path) {
            $this->get($path)->assertOk()->assertSee($payload)->assertDontSee($payload, false);
        }
    }

    public static function permittedDetails(): array
    {
        return [
            [AuditAction::CustomerBlocked, ['reason' => 'Alasan uji'], ['Alasan blokir', 'Alasan uji']],
            [AuditAction::SessionRevoked, ['count' => 1], ['Jumlah sesi diakhiri', '1 sesi']],
            [AuditAction::SessionOthersRevoked, ['count' => 2], ['Jumlah sesi diakhiri', '2 sesi']],
            [AuditAction::LoginFailed, ['reason' => 'invalid_credentials'], ['Penyebab', 'Kredensial tidak cocok']],
            [AuditAction::SettingsUpdated, ['previous_shipping_fee' => 0, 'shipping_fee' => 4294967295, 'qris_changed' => true], ['Rp0', 'Rp4.294.967.295', 'Gambar diganti']],
            [AuditAction::SettingsUpdated, ['qris_changed' => false], ['Gambar tetap']],
        ];
    }

    #[DataProvider('permittedDetails')]
    public function test_only_action_specific_metadata_is_passed_to_view(AuditAction $action, array $metadata, array $expected): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $secrets = ['password' => 'secret-test-password', 'password_hash' => 'secret-test-hash', 'token' => 'secret-test-token',
            'reset_link' => 'https://invalid.test/reset/secret-link', 'session_id' => 'secret-test-session-id',
            'handle' => 'secret-test-handle', 'cookie' => 'secret-test-cookie', 'payload' => 'secret-test-payload',
            'request' => ['nested_secret' => 'secret-test-request']];
        $log = AuditLog::factory()->create(['action' => $action, 'metadata' => $metadata + $secrets]);
        $response = $this->get('/owner/audit-log/'.$log->id)->assertOk();
        foreach ($expected as $text) {
            $response->assertSee($text);
        }
        $projected = json_encode($response->viewData('event'));
        foreach (['secret-test-', 'secret-link'] as $secret) {
            $this->assertStringNotContainsString($secret, $projected);
            $response->assertDontSee($secret);
            $list = $this->get('/owner/audit-log')->assertOk();
            $this->assertStringNotContainsString($secret, json_encode($list->viewData('events')->items()));
        }
        $this->assertArrayNotHasKey('metadata', $response->viewData('event'));
    }

    public function test_malformed_or_wrong_action_metadata_cannot_become_displayed_details(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        foreach ([
            [AuditAction::CustomerBlocked, ['reason' => ['password' => 'secret-test-value']]],
            [AuditAction::SessionRevoked, ['count' => '<script>secret-test-value</script>']],
            [AuditAction::SessionOthersRevoked, ['count' => -1]],
            [AuditAction::LoginFailed, ['reason' => 'secret-test-value']],
            [AuditAction::SettingsUpdated, ['shipping_fee' => [], 'previous_shipping_fee' => -1, 'qris_changed' => 'secret-test-value']],
            [AuditAction::PasswordChanged, ['reason' => 'secret-test-value', 'count' => 7]],
            [AuditAction::StaffDeleted, ['reason' => 'secret-test-value']],
        ] as [$action, $metadata]) {
            $log = AuditLog::factory()->create(['action' => $action, 'metadata' => $metadata]);
            $response = $this->get('/owner/audit-log/'.$log->id)->assertOk()->assertDontSee('secret-test-value')->assertSee('Tidak ada rincian tambahan.');
            $this->assertSame([], $response->viewData('event')['details']);
        }
    }

    public static function mutationMethods(): array
    {
        return [['POST'], ['PUT'], ['PATCH'], ['DELETE']];
    }

    #[DataProvider('mutationMethods')]
    public function test_even_owner_has_no_http_audit_mutations(string $method): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);
        $log = AuditLog::factory()->create(['target_label' => 'Original target']);
        $this->call($method, '/owner/audit-log', ['actor_id' => $owner->id, 'target_label' => 'Forged'])->assertStatus(405);
        $this->call($method, '/owner/audit-log/'.$log->id, ['target_label' => 'Forged'])->assertStatus(405);
        $this->assertFalse(Gate::forUser($owner)->allows('update', $log));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $log));
        $this->assertSame('Original target', $log->fresh()->target_label);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_unknown_or_non_numeric_detail_identifier_returns_not_found(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        foreach (['99999', 'not-an-id', '1-or-1', '9999999999999999999999999999'] as $id) {
            $this->get('/owner/audit-log/'.$id)->assertNotFound();
        }
    }
}
