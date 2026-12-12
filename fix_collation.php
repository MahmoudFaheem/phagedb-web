<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=phagedb;charset=utf8mb4", "root", "root", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 1. Set database-level default
    $pdo->exec("ALTER DATABASE phagedb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

    // 2. Fetch all tables in phagedb
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    foreach ($tables as $table) {
        // Convert table and all its string columns
        $pdo->exec("ALTER TABLE `$table` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        echo "Standardized table collation: $table\n";
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "\nAll tables successfully aligned to utf8mb4_unicode_ci!\n";

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}