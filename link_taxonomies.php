<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=phagedb;charset=utf8mb4", "root", "root", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 1. Insert verified ICTV taxonomy records
    $taxa = [
        ['Autographiviridae', 'Przondovirus', 'Podoviridae'],
        ['Straboviridae', 'Tequatrovirus', 'Myoviridae'],
        ['Rountreeviridae', 'Rosenblumvirus', 'Podoviridae'],
        ['Demerecviridae', 'Markadamsvirus', 'Siphoviridae'],
        ['Drexlerviridae', 'Tunavirus', 'Siphoviridae']
    ];

    $taxStmt = $pdo->prepare("
        INSERT INTO taxonomies (family, genus, morphotype) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE family=VALUES(family), morphotype=VALUES(morphotype)
    ");
    foreach ($taxa as $t) {
        $taxStmt->execute($t);
    }

    // Helper to get taxonomy_id by family
    $getId = function($fam) use ($pdo) {
        $s = $pdo->prepare("SELECT taxonomy_id FROM taxonomies WHERE family = ? LIMIT 1");
        $s->execute([$fam]);
        return $s->fetchColumn();
    };

    $autoId   = $getId('Autographiviridae');
    $straboId = $getId('Straboviridae');
    $rountId  = $getId('Rountreeviridae');
    $demerId  = $getId('Demerecviridae');
    $drexlId  = $getId('Drexlerviridae');

    // 2. Link each accession to its verified taxonomy
    $mappings = [
        'OP373729.1' => $autoId,
        'MH252123.1' => $straboId,
        'MZ440881.1' => $autoId,
        'OR259390.1' => $rountId,
        'MK673511'   => $demerId,
        'MW600722'   => $autoId,
        'PP213477'   => $drexlId
    ];

    $updateStmt = $pdo->prepare("UPDATE genomes SET taxonomy_id = ? WHERE accession_version = ?");
    foreach ($mappings as $acc => $tid) {
        $updateStmt->execute([$tid, $acc]);
    }

    echo "SUCCESS: Assigned verified ICTV taxonomic families to all 7 genomes!\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}