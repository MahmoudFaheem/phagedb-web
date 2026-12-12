<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=phagedb;charset=utf8mb4", "root", "root", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Check existing columns in genomes
    $stmt = $pdo->query("SHOW COLUMNS FROM genomes");
    $existingCols = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('taxonomy_id', $existingCols, true)) {
        $pdo->exec("ALTER TABLE genomes ADD COLUMN taxonomy_id INT NULL AFTER phage_name;");
        echo "Added column: taxonomy_id\n";
    }

    if (!in_array('isolation_governorate', $existingCols, true)) {
        $pdo->exec("ALTER TABLE genomes ADD COLUMN isolation_governorate VARCHAR(100) DEFAULT 'Cairo' AFTER country;");
        echo "Added column: isolation_governorate\n";
    }

    if (!in_array('gc_content', $existingCols, true)) {
        $pdo->exec("ALTER TABLE genomes ADD COLUMN gc_content DECIMAL(4,2) NULL AFTER sequence_length_bp;");
        echo "Added column: gc_content\n";
    }

    if (!in_array('life_cycle', $existingCols, true)) {
        $pdo->exec("ALTER TABLE genomes ADD COLUMN life_cycle ENUM('Lytic', 'Lysogenic', 'Chronic') DEFAULT 'Lytic' AFTER topology;");
        echo "Added column: life_cycle\n";
    }

    // Assign sample taxonomy IDs based on host genus
    $pdo->exec("
        UPDATE genomes SET taxonomy_id = 1 WHERE host_genus = 'Klebsiella' AND sequence_length_bp > 100000;
        UPDATE genomes SET taxonomy_id = 2 WHERE host_genus = 'Klebsiella' AND sequence_length_bp <= 100000;
        UPDATE genomes SET taxonomy_id = 3 WHERE host_genus = 'Escherichia';
        UPDATE genomes SET taxonomy_id = 5 WHERE host_genus = 'Staphylococcus';
    ");

    echo "SUCCESS: 'genomes' table columns verified and populated.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}