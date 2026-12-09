<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$rows = App\Models\Showtime::selectRaw('showtime_date, count(*) c')
    ->groupBy('showtime_date')
    ->orderBy('showtime_date')
    ->get();
foreach ($rows as $r) {
    echo $r->showtime_date . ' = ' . $r->c . PHP_EOL;
}
echo 'now: ' . now()->format('Y-m-d H:i:s') . PHP_EOL;
echo 'today scheduled: ' . App\Models\Showtime::whereDate('showtime_date', today())->where('status', 'scheduled')->count() . PHP_EOL;
