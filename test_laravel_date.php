<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

// Check what value is actually stored in the DB for a date cast column
$pdo = DB::connection()->getPdo();
$pdo->exec("CREATE TABLE IF NOT EXISTS test_ra (id INTEGER PRIMARY KEY, recorded_date DATE)");
$pdo->exec("INSERT INTO test_ra (recorded_date) VALUES ('2024-01-31')");
$row = $pdo->query("SELECT recorded_date, typeof(recorded_date) as t FROM test_ra")->fetch(PDO::FETCH_ASSOC);
var_dump($row);
$pdo->exec("DROP TABLE test_ra");
