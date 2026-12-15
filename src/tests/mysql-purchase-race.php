<?php

// CI の使い捨て MySQL で、同じ未販売商品を読んだ二人が同時に注文する。
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->environment('testing') || DB::getDriverName() !== 'mysql' || DB::getDatabaseName() !== 'market_test') {
    throw new LogicException('専用の MySQL market_test が必要です。');
}

if ($argc === 3) {
    $item = Item::findOrFail($argv[1]);
    $buyer = User::findOrFail($argv[2]);
    if ($item->is_sold) {
        throw new RuntimeException('開始時点で売り切れです。');
    }

    fwrite(STDOUT, 'ready '.DB::scalar('SELECT CONNECTION_ID()')."\n");
    $error = app(PurchaseService::class)->complete($item, $buyer);
    echo match ($error) {
        null => 'ordered',
        'この商品は既に売り切れです。' => 'sold',
        default => throw new RuntimeException($error),
    };
    exit;
}

$item = Item::factory()->create();
$buyers = User::factory(2)->create(['postal_code' => '1234567', 'address' => 'テスト町']);
$workers = DB::transaction(function () use ($item, $buyers) {
    Item::lockForUpdate()->findOrFail($item->id);
    $processes = [];
    $ids = [];
    foreach ($buyers as $buyer) {
        $worker = new Process([PHP_BINARY, __FILE__, $item->id, $buyer->id]);
        $worker->setTimeout(15)->start();
        if (!$worker->waitUntil(fn ($type, $output) => $type === Process::OUT && preg_match('/ready [0-9]+\n/', $output) === 1)) {
            throw new RuntimeException('購入処理の準備に失敗しました。'.$worker->getErrorOutput());
        }
        $processes[] = $worker;
        $ids[] = (int) substr($worker->getOutput(), 6);
    }

    // Only release our row lock once both test connections are executing
    // their locking reads. The test account can see its own connections.
    $deadline = hrtime(true) + 8_000_000_000;
    do {
        $pending = 0;
        foreach (DB::select('SHOW FULL PROCESSLIST') as $connection) {
            if (in_array((int) $connection->Id, $ids, true)
                && preg_match('/from `items` .*for update/i', $connection->Info ?? '')) {
                $pending++;
            }
        }
        if ($pending === 2) {
            return $processes;
        }
        usleep(10000);
    } while (hrtime(true) < $deadline);

    throw new RuntimeException('同じ商品のロック待ちを2件確認できませんでした。');
});

$results = [];
foreach ($workers as $worker) {
    if ($worker->wait() !== 0) {
        throw new RuntimeException('購入処理でエラーが発生しました。'.$worker->getErrorOutput());
    }
    $results[] = trim(preg_replace('/^ready [0-9]+\n/', '', $worker->getOutput()));
}
sort($results);
$order = Purchase::where('item_id', $item->id)->sole();
if ($results !== ['ordered', 'sold'] || !$item->fresh()->is_sold || !$buyers->contains('id', $order->user_id)
    || $order->price !== $item->price || $order->status !== Purchase::DEMO_ORDERED) {
    throw new RuntimeException('注文と在庫が一致しません。');
}

echo "PASS mysql: 2 overlapping locking reads, 2 buyers, 1 order, 1 rejected, sold=true, price matched\n";
