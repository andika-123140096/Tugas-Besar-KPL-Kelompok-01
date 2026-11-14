<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\PasswordRecovery;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AccountAdministrationConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrent transactions require MySQL.');
        }
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
        $this->artisan('migrate:fresh', ['--force' => true]);
        RefreshDatabaseState::$migrated = false;
    }

    /** @param list<array{operation: string, actor_id?: int, target_id?: int, token?: string}> $operations
     * @return list<array{result: string, hash?: string}>
     */
    private function concurrently(array $operations): array
    {
        $barrier = tempnam(sys_get_temp_dir(), 'recovery-barrier-');
        unlink($barrier);
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = getenv('RECOVERY_TEST_DATABASE');
if (!is_string($db) || !preg_match('/^[a-zA-Z0-9_]+_test$/', $db)) { exit(2); }
config(['database.default' => 'mysql', 'database.connections.mysql.database' => $db, 'database.connections.mysql.url' => null, 'cache.default' => 'array']);
\Illuminate\Support\Facades\DB::purge('mysql');
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$deadline = microtime(true) + 10;
while (!file_exists($input['barrier'])) { if (microtime(true) > $deadline) { exit(3); } usleep(1000); }
try {
    $service = app(\App\Services\PasswordRecovery::class);
    if ($input['operation'] === 'consume') {
        $service->consume($input['token'], 'concurrent-new-password', '127.0.0.1');
        echo json_encode(['result' => 'ok']);
    } elseif ($input['operation'] === 'issue') {
        $target = \App\Models\User::findOrFail($input['target_id']);
        $issued = $service->issue(\App\Models\User::findOrFail($input['actor_id']), $target, '127.0.0.1', $target->phone);
        $token = basename(parse_url($issued['url'], PHP_URL_PATH));
        echo json_encode(['result' => 'ok', 'hash' => hash('sha256', $token)]);
    } else {
        $actor = \App\Models\User::findOrFail($input['actor_id']);
        $target = \App\Models\User::findOrFail($input['target_id']);
        $admin = app(\App\Services\AccountAdministration::class);
        if ($input['operation'] === 'block') { $admin->block($actor, $target, 'Alasan uji bersamaan', '127.0.0.1'); }
        else { $admin->deleteStaff($actor, $target, $target->username, '127.0.0.1'); }
        echo json_encode(['result' => 'ok']);
    }
} catch (\Illuminate\Validation\ValidationException|\Illuminate\Database\Eloquent\ModelNotFoundException|\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) { echo json_encode(['result' => 'denied']); }
catch (\Throwable $exception) { fwrite(STDERR, $exception::class); exit(1); }
PHP;
        $processes = [];
        try {
            foreach ($operations as $operation) {
                $process = new Process([PHP_BINARY, '-r', $code], base_path(), ['RECOVERY_TEST_DATABASE' => DB::connection()->getDatabaseName()]);
                $process->setTimeout(20);
                $process->setInput(json_encode($operation + ['barrier' => $barrier], JSON_THROW_ON_ERROR));
                $process->start();
                $processes[] = $process;
            }
            touch($barrier);
            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
                $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            return $results;
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            if (file_exists($barrier)) {
                unlink($barrier);
            }
        }
    }

    public function test_block_racing_token_consumption_always_finishes_blocked(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $issued = app(PasswordRecovery::class)->issue($actor, $target, null, $target->phone);
        $token = basename(parse_url($issued['url'], PHP_URL_PATH));
        $results = $this->concurrently([['operation' => 'consume', 'token' => $token], ['operation' => 'block', 'actor_id' => $actor->id, 'target_id' => $target->id]]);
        $this->assertSame('ok', $results[1]['result']);
        $this->assertContains($results[0]['result'], ['ok', 'denied']);
        $target->refresh();
        $this->assertSame(AccountLockReason::Blocked, $target->lock_reason);
        $this->assertTrue($target->isLocked());
        $this->assertSame(1, $target->session_version);
        $this->assertNull(app(PasswordRecovery::class)->usableToken($token));
        $this->assertSame(0, $target->passwordResetTokens()->whereNull('used_at')->count());
    }

    public function test_two_blocks_commit_one_change_and_one_audit(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $results = $this->concurrently(array_fill(0, 2, ['operation' => 'block', 'actor_id' => $actor->id, 'target_id' => $target->id]));
        $this->assertEqualsCanonicalizing(['ok', 'denied'], array_column($results, 'result'));
        $this->assertSame(1, $target->fresh()->session_version);
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::CustomerBlocked)->count());
    }

    public function test_deleting_an_issuer_keeps_only_fully_committed_links_for_other_accounts(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create();
        $buyer = User::factory()->create();
        $results = $this->concurrently([['operation' => 'issue', 'actor_id' => $staff->id, 'target_id' => $buyer->id], ['operation' => 'delete', 'actor_id' => $owner->id, 'target_id' => $staff->id]]);
        $this->assertSame('ok', $results[1]['result']);
        $this->assertContains($results[0]['result'], ['ok', 'denied']);
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        if ($results[0]['result'] === 'ok') {
            $token = $buyer->passwordResetTokens()->sole();
            $this->assertNull($token->created_by);
            $this->assertSame($results[0]['hash'], $token->token_hash);
            $this->assertSame(AccountLockReason::Reset, $buyer->fresh()->lock_reason);
        } else {
            $this->assertSame(0, $buyer->passwordResetTokens()->count());
            $this->assertFalse($buyer->fresh()->isLocked());
        }
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::StaffDeleted)->count());
    }
}
