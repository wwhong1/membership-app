<?php
$pdo = new PDO('sqlite::memory:');
$pdo->exec('CREATE TABLE t (d DATE)');
$pdo->exec("INSERT INTO t VALUES ('2024-01-31')");
$row = $pdo->query("SELECT d, (d <= '2024-01-31') as lte, (d >= '2024-01-01') as gte FROM t")->fetch(PDO::FETCH_ASSOC);
var_dump($row);

// Also check what happens with timestamps
$pdo2 = new PDO('sqlite::memory:');
$pdo2->exec('CREATE TABLE t2 (d DATETIME)');
$pdo2->exec("INSERT INTO t2 VALUES ('2024-01-31 00:00:00')");
$row2 = $pdo2->query("SELECT d, (d <= '2024-01-31') as lte FROM t2")->fetch(PDO::FETCH_ASSOC);
var_dump($row2);
