<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\StoreSettings;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class StoreSettingsConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrent settings transactions require MySQL.');
        }
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
        $this->artisan('migrate:fresh', ['--force' => true]);
        RefreshDatabaseState::$migrated = false;
        Storage::fake('local');
    }

    /** @param array{actor_id: int, fee: int, color?: int, barrier?: string, timeout?: int} $operation */
    private function worker(array $operation): Process
    {
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = getenv('SETTINGS_TEST_DATABASE');
if (!is_string($db) || !preg_match('/^[a-zA-Z0-9_]+_test$/', $db)) { exit(2); }
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
config(['database.default' => 'mysql', 'database.connections.mysql.database' => $db, 'database.connections.mysql.url' => null,
    'cache.default' => 'array', 'filesystems.disks.local.root' => $input['storage']]);
\Illuminate\Support\Facades\DB::purge('mysql');
\Illuminate\Support\Facades\DB::statement('SET SESSION innodb_lock_wait_timeout = '.(int) ($input['timeout'] ?? 10));
$actor = \App\Models\User::findOrFail($input['actor_id']);
$file = null;
if (isset($input['color'])) {
    $image = imagecreatetruecolor(20, 20);
    imagefill($image, 0, 0, $input['color']);
    ob_start(); imagepng($image); $bytes = ob_get_clean();
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('test-only.png', $bytes);
}
if (isset($input['barrier'])) {
    $deadline = microtime(true) + 10;
    while (!file_exists($input['barrier'])) { if (microtime(true) > $deadline) { exit(3); } usleep(1000); }
}
try {
    app(\App\Services\StoreSettings::class)->update($actor, $input['fee'], $file, '127.0.0.1');
    echo json_encode(['result' => 'ok']);
} catch (\Illuminate\Database\QueryException $exception) {
    if (($exception->errorInfo[1] ?? null) !== 1205) { fwrite(STDERR, $exception::class); exit(1); }
    echo json_encode(['result' => 'locked']);
} catch (\Throwable $exception) { fwrite(STDERR, $exception::class); exit(1); }
PHP;
        $process = new Process([PHP_BINARY, '-r', $code], base_path(), ['SETTINGS_TEST_DATABASE' => DB::connection()->getDatabaseName()]);
        $process->setTimeout(20);
        $process->setInput(json_encode($operation + ['storage' => Storage::disk('local')->path('')], JSON_THROW_ON_ERROR));

        return $process;
    }

    private function workerResult(Process $process): string
    {
        $process->wait();
        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR)['result'];
    }

    public function test_concurrent_replacements_commit_whole_pairs_and_serialized_audits(): void
    {
        $first = User::factory()->owner()->create();
        $second = User::factory()->owner()->create();
        $barrier = tempnam(sys_get_temp_dir(), 'settings-barrier-');
        unlink($barrier);
        $workers = [
            $this->worker(['actor_id' => $first->id, 'fee' => 1000, 'color' => 0xFF0000, 'barrier' => $barrier]),
            $this->worker(['actor_id' => $second->id, 'fee' => 2000, 'color' => 0x0000FF, 'barrier' => $barrier]),
        ];
        try {
            foreach ($workers as $worker) {
                $worker->start();
            }
            touch($barrier);
            foreach ($workers as $worker) {
                $this->assertSame('ok', $this->workerResult($worker));
            }
            $settings = StoreSetting::query()->sole();
            $decoded = imagecreatefromstring(Storage::disk('local')->get($settings->qris_image_path));
            $this->assertSame($settings->shipping_fee === 1000 ? 0xFF0000 : 0x0000FF, imagecolorat($decoded, 0, 0));
            $audits = AuditLog::query()->where('action', AuditAction::SettingsUpdated)->orderBy('id')->get();
            $this->assertCount(2, $audits);
            $this->assertSame(0, $audits[0]->metadata['previous_shipping_fee']);
            $this->assertSame($audits[0]->metadata['shipping_fee'], $audits[1]->metadata['previous_shipping_fee']);
            $this->assertSame($settings->shipping_fee, $audits[1]->metadata['shipping_fee']);
            $this->assertCount(2, Storage::disk('local')->allFiles());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            unlink($barrier);
        }
    }

    public function test_checkout_snapshot_holds_pair_until_transaction_ends_and_failed_update_cleans_new_file(): void
    {
        $owner = User::factory()->owner()->create();
        app(StoreSettings::class)->update($owner, 1000, UploadedFile::fake()->image('old.png'), null);
        DB::beginTransaction();
        $worker = $this->worker(['actor_id' => $owner->id, 'fee' => 9000, 'color' => 0xFF0000, 'timeout' => 1]);
        try {
            $snapshot = app(StoreSettings::class)->snapshotForCheckout();
            $worker->start();
            $this->assertSame('locked', $this->workerResult($worker));
            $this->assertSame($snapshot, app(StoreSettings::class)->snapshotForCheckout());
            $this->assertCount(1, Storage::disk('local')->allFiles());
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            DB::rollBack();
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }
        $worker = $this->worker(['actor_id' => $owner->id, 'fee' => 9000, 'color' => 0xFF0000]);
        $worker->start();
        $this->assertSame('ok', $this->workerResult($worker));
        $newSnapshot = DB::transaction(fn (): array => app(StoreSettings::class)->snapshotForCheckout());
        $this->assertSame(9000, $newSnapshot['shipping_fee']);
        $this->assertNotSame($snapshot['qris_image_path'], $newSnapshot['qris_image_path']);
        Storage::disk('local')->assertExists($snapshot['qris_image_path']);
    }

    public function test_checkout_snapshot_requires_the_callers_transaction(): void
    {
        $this->expectException(LogicException::class);
        app(StoreSettings::class)->snapshotForCheckout();
    }

    public function test_error_after_commit_preserves_file_that_may_already_be_referenced(): void
    {
        $owner = User::factory()->owner()->create();
        Event::listen(TransactionCommitted::class, function (): never {
            throw new RuntimeException('Simulated lost commit response');
        });
        try {
            app(StoreSettings::class)->update($owner, 5000, UploadedFile::fake()->image('qris.png'), null);
            $this->fail('The simulated commit response failure was not raised.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated lost commit response', $exception->getMessage());
            $settings = StoreSetting::query()->findOrFail(1);
            $this->assertSame(5000, $settings->shipping_fee);
            Storage::disk('local')->assertExists($settings->qris_image_path);
            $this->assertDatabaseCount('audit_logs', 1);
        } finally {
            Event::forget(TransactionCommitted::class);
        }
    }
}
