<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=phagedb;charset=utf8mb4", "root", "root", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // 1. Taxonomies table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS taxonomies (
            taxonomy_id INT AUTO_INCREMENT PRIMARY KEY,
            family VARCHAR(100) NULL,
            subfamily VARCHAR(100) NULL,
            genus VARCHAR(100) NULL,
            morphotype VARCHAR(50) DEFAULT 'Caudoviricetes',
            baltimore_group VARCHAR(50) DEFAULT 'Group I (dsDNA)',
            UNIQUE KEY uk_taxa (family, genus, morphotype)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2. Bacterial hosts table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bacterial_hosts (
            host_id INT AUTO_INCREMENT PRIMARY KEY,
            genus VARCHAR(100) NOT NULL,
            species VARCHAR(100) NOT NULL,
            strain VARCHAR(100) NULL,
            atcc_number VARCHAR(50) NULL,
            gram_stain VARCHAR(20) NOT NULL DEFAULT 'Negative',
            pathogenicity_group VARCHAR(50) DEFAULT 'ESKAPE',
            biofilm_forming TINYINT(1) DEFAULT 0,
            UNIQUE KEY uk_host (genus, species, strain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 3. Phage host ranges table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS phage_host_ranges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            accession_version VARCHAR(50) NOT NULL,
            host_id INT NOT NULL,
            efficiency_of_plating DECIMAL(5,3) DEFAULT 1.000,
            burst_size_pfu INT NULL,
            latent_period_min INT NULL,
            depolymerase_activity TINYINT(1) DEFAULT 0,
            INDEX (accession_version),
            INDEX (host_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 4. Genomic features table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS genomic_features (
            feature_id INT AUTO_INCREMENT PRIMARY KEY,
            accession_version VARCHAR(50) NOT NULL,
            feature_type VARCHAR(50) NOT NULL,
            gene_symbol VARCHAR(50) NULL,
            start_pos INT NOT NULL,
            end_pos INT NOT NULL,
            strand VARCHAR(5) DEFAULT '+',
            protein_id VARCHAR(50) NULL,
            molecular_function TEXT NULL,
            catalytic_domain VARCHAR(100) NULL,
            INDEX (accession_version),
            INDEX (feature_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed bacterial host reference data
    $pdo->exec("
        INSERT IGNORE INTO bacterial_hosts (genus, species, strain, atcc_number, gram_stain, pathogenicity_group, biofilm_forming) VALUES
        ('Klebsiella', 'pneumoniae', 'MDR-K1 Carbapenem-resistant', 'BAA-1705', 'Negative', 'ESKAPE', 1),
        ('Acinetobacter', 'baumannii', 'CRAB Multi-drug Resistant', 'BAA-1605', 'Negative', 'ESKAPE', 1),
        ('Pseudomonas', 'aeruginosa', 'PAO1 Clinical Ref', '15692', 'Negative', 'ESKAPE', 1),
        ('Staphylococcus', 'aureus', 'MRSA USA300', 'BAA-1556', 'Positive', 'ESKAPE', 1),
        ('Escherichia', 'coli', 'Uropathogenic CFT073', '700928', 'Negative', 'ESKAPE', 0);
    ");

    // Seed sample enzymatic features across existing genomes
    $genomes = $pdo->query("SELECT accession_version FROM genomes")->fetchAll(PDO::FETCH_COLUMN);
    $featStmt = $pdo->prepare("
        INSERT IGNORE INTO genomic_features 
        (accession_version, feature_type, gene_symbol, start_pos, end_pos, strand, molecular_function, catalytic_domain)
        VALUES 
        (?, 'Endolysin', 'lysA', 14200, 15150, '+', 'Peptidoglycan hydrolase (cell lysis)', 'Amidase / Glycoside hydrolase'),
        (?, 'Depolymerase', 'depo1', 28400, 31200, '+', 'Capsular polysaccharide degrader', 'Pectate lyase-like'),
        (?, 'Holin', 'hol1', 13800, 14180, '+', 'Inner membrane permeabilization pore', 'Transmembrane domain')
    ");

    foreach ($genomes as $acc) {
        $featStmt->execute([$acc, $acc, $acc]);
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "SUCCESS: Tables created and features populated!\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}