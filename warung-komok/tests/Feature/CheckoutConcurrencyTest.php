<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrent checkout transactions require MySQL.');
        }
        $this->assertStringEndsWith('_test', DB::connection()->getDatabaseName());
        $this->artisan('migrate:fresh', ['--force' => true]);
        RefreshDatabaseState::$migrated = false;
        Storage::fake('local');
    }

    /** @param array{user_id: int, barrier: string, storage_root: string} $operation */
    private function worker(array $operation): Process
    {
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$db = getenv('CHECKOUT_TEST_DATABASE');
if (!is_string($db) || !preg_match('/^[a-zA-Z0-9_]+_test$/', $db)) { exit(2); }
config([
    'database.default' => 'mysql',
    'database.connections.mysql.database' => $db,
    'database.connections.mysql.url' => null,
    'cache.default' => 'array',
    'filesystems.disks.local.root' => $input['storage_root'],
]);
\Illuminate\Support\Facades\DB::purge('mysql');
$deadline = microtime(true) + 10;
while (!file_exists($input['barrier'])) { if (microtime(true) > $deadline) { exit(3); } usleep(1000); }
try {
    $buyer = \App\Models\User::query()->findOrFail($input['user_id']);
    $order = app(\App\Services\Checkout::class)->placeOrder($buyer, null, '127.0.0.1');
    echo json_encode(['result' => 'ok', 'order_id' => (string) $order->getKey()]);
} catch (\Illuminate\Validation\ValidationException) {
    echo json_encode(['result' => 'denied']);
} catch (\Throwable $exception) {
    fwrite(STDERR, $exception::class.' '.$exception->getMessage());
    exit(1);
}
PHP;
        $process = new Process(
            [PHP_BINARY, '-r', $code],
            base_path(),
            ['CHECKOUT_TEST_DATABASE' => DB::connection()->getDatabaseName()],
        );
        $process->setTimeout(30);
        $process->setInput(json_encode($operation, JSON_THROW_ON_ERROR));

        return $process;
    }

    public function test_two_buyers_competing_for_last_stock_create_at_most_one_order(): void
    {
        $qrisPath = 'images/'.str_repeat('d', 32).'.png';
        Storage::disk('local')->put($qrisPath, 'qris-test');
        StoreSetting::query()->whereKey(1)->update(['shipping_fee' => 5000, 'qris_image_path' => $qrisPath]);

        $buyers = [
            User::factory()->create([
                'address' => 'Jl. Melati 1', 'village' => 'Way Huwi', 'district' => 'Jati Agung',
                'regency' => 'Lampung Selatan', 'province' => 'Lampung',
            ]),
            User::factory()->create([
                'address' => 'Jl. Melati 2', 'village' => 'Way Huwi', 'district' => 'Jati Agung',
                'regency' => 'Lampung Selatan', 'province' => 'Lampung',
            ]),
        ];
        $product = Product::query()->create([
            'name' => 'Stok terakhir', 'description' => 'Uji checkout bersamaan', 'price' => 10000, 'stock' => 1,
        ]);
        foreach ($buyers as $buyer) {
            CartItem::query()->forceCreate([
                'user_id' => $buyer->id,
                'product_id' => (string) $product->getKey(),
                'quantity' => 1,
            ]);
        }

        $barrier = tempnam(sys_get_temp_dir(), 'checkout-barrier-');
        unlink($barrier);
        $storageRoot = Storage::disk('local')->path('');
        $workers = array_map(
            fn (User $buyer): Process => $this->worker([
                'user_id' => $buyer->id,
                'barrier' => $barrier,
                'storage_root' => $storageRoot,
            ]),
            $buyers,
        );

        try {
            foreach ($workers as $worker) {
                $worker->start();
            }
            touch($barrier);
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
                $results[] = json_decode($worker->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            $this->assertEqualsCanonicalizing(['ok', 'denied'], array_column($results, 'result'));
            $this->assertSame(0, $product->fresh()->stock);
            $this->assertDatabaseCount('orders', 1);
            $this->assertDatabaseCount('order_items', 1);
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame(1, \App\Models\AuditLog::query()->where('action', AuditAction::OrderCreated)->count());
            $this->assertSame(1, CartItem::query()->count());

            $winner = collect($results)->firstWhere('result', 'ok');
            $order = Order::query()->findOrFail($winner['order_id']);
            $this->assertSame(1, $order->items()->sole()->quantity);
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
