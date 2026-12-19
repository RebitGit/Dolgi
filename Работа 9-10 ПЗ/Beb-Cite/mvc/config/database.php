<?php
// mvc/config/database.php
declare(strict_types=1);

function getPdo(): PDO
{
    $dbPath = __DIR__ . '/../../college_bank.sqlite';

    if (!file_exists($dbPath)) {
        throw new RuntimeException('База данных не найдена: ' . $dbPath);
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $pdo;
}