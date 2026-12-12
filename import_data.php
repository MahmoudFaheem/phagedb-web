<?php
require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

echo "Starting PhageDB Ingestion...\n";
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
$pdo->exec("TRUNCATE TABLE phage_publications;");
$pdo->exec("TRUNCATE TABLE genomes;");
$pdo->exec("TRUNCATE TABLE publications;");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

$gFile = __DIR__ . '/genomes.csv';
if (file_exists($gFile)) {
    $h = fopen($gFile, 'r');
    fgetcsv($h);
    $stmt = $pdo->prepare("INSERT INTO genomes VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $cnt = 0;
    while (($r = fgetcsv($h)) !== false) {
        if (empty($r[0])) continue;
        $stmt->execute([
            trim($r[0]), trim($r[1]), trim($r[2]) ?: 'GenBank', trim($r[3]), trim($r[4]),
            (int)preg_replace('/[^\d]/', '', $r[5]), trim($r[6]) ?: 'Complete', trim($r[7]) ?: 'Linear',
            !empty($r[8]) ? (int)$r[8] : null, !empty($r[9]) ? trim($r[9]) : null,
            !empty($r[10]) ? trim($r[10]) : null, !empty($r[11]) ? date('Y-m-d', strtotime(trim($r[11]))) : null
        ]);
        $cnt++;
    }
    fclose($h);
    echo "Ingested $cnt genome records.\n";
} else {
    echo "Notice: genomes.csv not found.\n";
}

$pFile = __DIR__ . '/publications.csv';
if (file_exists($pFile)) {
    $h = fopen($pFile, 'r');
    fgetcsv($h);
    $stmt = $pdo->prepare("INSERT INTO publications VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $cnt = 0;
    while (($r = fgetcsv($h)) !== false) {
        if (empty($r[0])) continue;
        $stmt->execute([
            (int)$r[0], !empty($r[1]) ? trim($r[1]) : null, trim($r[2]), !empty($r[3]) ? trim($r[3]) : null,
            !empty($r[4]) ? (int)$r[4] : null, trim($r[5]) ?: 'Human Health', !empty($r[6]) ? trim($r[6]) : null,
            trim($r[7]) ?: 'Unclear', trim($r[8]) ?: 'Unclear', trim($r[9]) ?: 'Unclear',
            !empty($r[10]) ? trim($r[10]) : null, !empty($r[11]) ? trim($r[11]) : null
        ]);
        $cnt++;
    }
    fclose($h);
    echo "Ingested $cnt publication records.\n";
} else {
    echo "Notice: publications.csv not found.\n";
}

$lFile = __DIR__ . '/phage_publications.csv';
if (file_exists($lFile)) {
    $h = fopen($lFile, 'r');
    fgetcsv($h);
    $stmt = $pdo->prepare("INSERT IGNORE INTO phage_publications (accession_version, pmid) VALUES (?, ?)");
    $cnt = 0;
    while (($r = fgetcsv($h)) !== false) {
        if (empty($r[0]) || empty($r[1])) continue;
        $stmt->execute([trim($r[0]), (int)$r[1]]);
        $cnt++;
    }
    fclose($h);
    echo "Ingested $cnt linkage records.\n";
} else {
    echo "Notice: phage_publications.csv not found.\n";
}

echo "Database ingestion finished successfully!\n";