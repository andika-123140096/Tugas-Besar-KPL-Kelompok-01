<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class OwnerSeederConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrent owner seeding requires MySQL.');
        }
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
        $this->artisan('migrate:fresh', ['--force' => true]);
        RefreshDatabaseState::$migrated = false;
    }

    /** @param array{barrier: string} $operation */
    private function worker(array $operation): Process
    {
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$db = getenv('OWNER_SEED_TEST_DATABASE');
if (!is_string($db) || !preg_match('/^[a-zA-Z0-9_]+_test$/', $db)) { exit(2); }
config([
    'database.default' => 'mysql',
    'database.connections.mysql.database' => $db,
    'database.connections.mysql.url' => null,
    'owner.full_name' => 'Owner uji bersamaan',
    'owner.username' => 'owner.bersamaan',
    'owner.phone' => '08123456789',
    'owner.password' => 'password-seed-uji',
]);
\Illuminate\Support\Facades\DB::purge('mysql');
$deadline = microtime(true) + 10;
while (!file_exists($input['barrier'])) { if (microtime(true) > $deadline) { exit(3); } usleep(1000); }
try {
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--class' => \Database\Seeders\OwnerSeeder::class,
        '--force' => true,
    ]);
    echo json_encode(['result' => 'ok']);
} catch (\Throwable $exception) {
    fwrite(STDERR, $exception::class.' '.$exception->getMessage());
    exit(1);
}
PHP;
        $process = new Process(
            [PHP_BINARY, '-r', $code],
            base_path(),
            ['OWNER_SEED_TEST_DATABASE' => DB::connection()->getDatabaseName()],
        );
        $process->setTimeout(30);
        $process->setInput(json_encode($operation, JSON_THROW_ON_ERROR));

        return $process;
    }

    public function test_simultaneous_owner_seeds_create_one_owner_and_one_audit(): void
    {
        $barrier = tempnam(sys_get_temp_dir(), 'owner-seed-barrier-');
        unlink($barrier);
        $workers = [$this->worker(['barrier' => $barrier]), $this->worker(['barrier' => $barrier])];

        try {
            foreach ($workers as $worker) {
                $worker->start();
            }
            touch($barrier);
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
                $this->assertSame(['result' => 'ok'], json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR));
            }

            $owner = User::query()->sole();
            $this->assertSame('owner.bersamaan', $owner->username);
            $this->assertSame(UserRole::Owner, $owner->role);
            $this->assertSame(1, AuditLog::query()->where('action', AuditAction::OwnerSeeded)->count());
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop();
                }
            }
            if (file_exists($barrier)) {
                unlink($barrier);
            }
        }
    }
}
