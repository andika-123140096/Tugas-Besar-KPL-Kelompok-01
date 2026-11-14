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

class PasswordRecoveryConcurrencyTest extends TestCase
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
    } else {
        $target = \App\Models\User::findOrFail($input['target_id']);
        $issued = $service->issue(\App\Models\User::findOrFail($input['actor_id']), $target, '127.0.0.1', $target->phone);
        $token = basename(parse_url($issued['url'], PHP_URL_PATH));
        echo json_encode(['result' => 'ok', 'hash' => hash('sha256', $token)]);
    }
} catch (\Illuminate\Validation\ValidationException) { echo json_encode(['result' => 'denied']); }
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

    public function test_two_consumptions_allow_exactly_one_success(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $issued = app(PasswordRecovery::class)->issue($actor, $target, null, $target->phone);
        $token = basename(parse_url($issued['url'], PHP_URL_PATH));
        $results = $this->concurrently([['operation' => 'consume', 'token' => $token], ['operation' => 'consume', 'token' => $token]]);
        $this->assertEqualsCanonicalizing(['ok', 'denied'], array_column($results, 'result'));
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::PasswordReset->value)->count());
        $this->assertNotNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertTrue(Hash::check('concurrent-new-password', $target->fresh()->password));
    }

    public function test_two_issuances_leave_only_one_pending_link(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $operations = array_fill(0, 2, ['operation' => 'issue', 'actor_id' => $actor->id, 'target_id' => $target->id]);
        $results = $this->concurrently($operations);
        $this->assertSame(['ok', 'ok'], array_column($results, 'result'));
        $this->assertCount(2, array_unique(array_column($results, 'hash')));
        $this->assertContains($target->passwordResetTokens()->sole()->token_hash, array_column($results, 'hash'));
        $this->assertTrue($target->fresh()->isLocked());
    }

    public function test_reissue_racing_consumption_never_keeps_the_old_link_valid(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $issued = app(PasswordRecovery::class)->issue($actor, $target, null, $target->phone);
        $token = basename(parse_url($issued['url'], PHP_URL_PATH));
        $results = $this->concurrently([['operation' => 'consume', 'token' => $token], ['operation' => 'issue', 'actor_id' => $actor->id, 'target_id' => $target->id]]);
        $this->assertSame('ok', $results[1]['result']);
        $this->assertContains($results[0]['result'], ['ok', 'denied']);
        $this->assertNull(app(PasswordRecovery::class)->usableToken($token));
        $this->assertSame($results[1]['hash'], $target->passwordResetTokens()->whereNull('used_at')->sole()->token_hash);
        $this->assertSame(AccountLockReason::Reset, $target->fresh()->lock_reason);
    }
}
