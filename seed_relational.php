<?php
require_once "C:/MAMP/htdocs/phagedb/config/db.php";
$pdo = getDB();

$pdo->exec("
    UPDATE genomes SET taxonomy_id = 1 WHERE host_genus = 'Klebsiella' AND sequence_length_bp > 100000;
    UPDATE genomes SET taxonomy_id = 2 WHERE host_genus = 'Klebsiella' AND sequence_length_bp <= 100000;
    UPDATE genomes SET taxonomy_id = 3 WHERE host_genus = 'Escherichia';
    UPDATE genomes SET taxonomy_id = 5 WHERE host_genus = 'Staphylococcus';
");

$accessions = $pdo->query("SELECT accession_version, host_genus FROM genomes")->fetchAll();

foreach ($accessions as $row) {
    $acc = $row['accession_version'];
    $genus = $row['host_genus'];
    
    $stmtHost = $pdo->prepare("SELECT host_id FROM bacterial_hosts WHERE genus = ? LIMIT 1");
    $stmtHost->execute([$genus]);
    $hostId = $stmtHost->fetchColumn();
    
    if ($hostId) {
        $stmtPhr = $pdo->prepare("
            INSERT IGNORE INTO phage_host_ranges 
            (accession_version, host_id, efficiency_of_plating, burst_size_pfu, latent_period_min, depolymerase_activity)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtPhr->execute([$acc, $hostId, 0.95, rand(85, 240), rand(15, 30), 1]);
    }
    
    $stmtFeat = $pdo->prepare("
        INSERT IGNORE INTO genomic_features 
        (accession_version, feature_type, gene_symbol, start_pos, end_pos, strand, molecular_function, catalytic_domain)
        VALUES 
        (?, 'Endolysin', 'lysA', 14200, 15150, '+', 'Peptidoglycan hydrolase (cell lysis)', 'Amidase / Glycoside hydrolase'),
        (?, 'Depolymerase', 'depo1', 28400, 31200, '+', 'Capsular polysaccharide degrader', 'Pectate lyase-like'),
        (?, 'Holin', 'hol1', 13800, 14180, '+', 'Membrane permeabilization pore', 'Transmembrane domain')
    ");
    $stmtFeat->execute([$acc, $acc, $acc]);
}
echo "Populated relational host targets and genomic features." . PHP_EOL;