<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$txs = App\Models\TicketSale::with('showtime')->latest()->get();
foreach ($txs as $t) {
    $st = $t->showtime;
    echo $t->transaction_code . ' | tx#' . $t->id
        . ' | show ' . ($st ? $st->showtime_date . ' ' . $st->start_time . ' - ' . $st->end_time : '-')
        . ' | seats ' . implode(',', $t->seats_snapshot ?? [])
        . PHP_EOL;
}
