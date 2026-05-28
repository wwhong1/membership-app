<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check what the actual query looks like
$q = App\Models\RewardAchiever::query()
    ->where('recorded_date', '>=', '2024-01-01')
    ->where('recorded_date', '<=', '2024-01-31');
echo $q->toSql() . PHP_EOL;
echo 'Bindings: ' . implode(', ', $q->getBindings()) . PHP_EOL;

// Check if the cast is causing issues - Carbon date cast may convert to datetime
$r = new App\Models\RewardAchiever();
echo 'Casts: ' . print_r($r->getCasts(), true) . PHP_EOL;
