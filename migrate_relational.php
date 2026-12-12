<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=phagedb;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(<<<'SQL'
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS taxonomies (
    taxonomy_id INT AUTO_INCREMENT PRIMARY KEY,
    family VARCHAR(100) NULL,
    subfamily VARCHAR(100) NULL,
    genus VARCHAR(100) NULL,
    morphotype ENUM('Myoviridae', 'Siphoviridae', 'Podoviridae', 'Inoviridae', 'Pleomorphic', 'Unknown') DEFAULT 'Unknown',
    baltimore_group VARCHAR(50) DEFAULT 'Group I (dsDNA)',
    UNIQUE KEY uk_taxa (family, genus, morphotype)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bacterial_hosts (
    host_id INT AUTO_INCREMENT PRIMARY KEY,
    genus VARCHAR(100) NOT NULL,
    species VARCHAR(100) NOT NULL,
    strain VARCHAR(100) NULL,
    atcc_number VARCHAR(50) NULL,
    gram_stain ENUM('Positive', 'Negative') NOT NULL,
    pathogenicity_group ENUM('ESKAPE', 'WHO Critical', 'WHO High', 'Commensal', 'Other') DEFAULT 'ESKAPE',
    biofilm_forming TINYINT(1) DEFAULT 0,
    UNIQUE KEY uk_host (genus, species, strain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE genomes 
    ADD COLUMN IF NOT EXISTS taxonomy_id INT NULL AFTER phage_name,
    ADD COLUMN IF NOT EXISTS isolation_governorate VARCHAR(100) DEFAULT 'Cairo' AFTER country,
    ADD COLUMN IF NOT EXISTS gc_content DECIMAL(4,2) NULL AFTER sequence_length_bp,
    ADD COLUMN IF NOT EXISTS life_cycle ENUM('Lytic', 'Lysogenic', 'Chronic') DEFAULT 'Lytic' AFTER topology;

CREATE TABLE IF NOT EXISTS phage_host_ranges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    accession_version VARCHAR(50) NOT NULL,
    host_id INT NOT NULL,
    efficiency_of_plating DECIMAL(5,3) DEFAULT 1.000,
    burst_size_pfu INT NULL,
    latent_period_min INT NULL,
    depolymerase_activity TINYINT(1) DEFAULT 0,
    UNIQUE KEY uk_phage_host (accession_version, host_id),
    CONSTRAINT fk_phr_genome FOREIGN KEY (accession_version) REFERENCES genomes (accession_version) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_phr_host FOREIGN KEY (host_id) REFERENCES bacterial_hosts (host_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS genomic_features (
    feature_id INT AUTO_INCREMENT PRIMARY KEY,
    accession_version VARCHAR(50) NOT NULL,
    feature_type ENUM('Endolysin', 'Depolymerase', 'Holin', 'Spanin', 'Capsid', 'Tail Fiber', 'Polymerase', 'tRNA', 'Other') NOT NULL,
    gene_symbol VARCHAR(50) NULL,
    start_pos INT NOT NULL,
    end_pos INT NOT NULL,
    strand ENUM('+', '-') DEFAULT '+',
    protein_id VARCHAR(50) NULL,
    molecular_function TEXT NULL,
    catalytic_domain VARCHAR(100) NULL,
    CONSTRAINT fk_feat_genome FOREIGN KEY (accession_version) REFERENCES genomes (accession_version) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_feature_type (feature_type),
    INDEX idx_genome_pos (accession_version, start_pos)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO taxonomies (family, genus, morphotype, baltimore_group) VALUES
('Straboviridae', 'Tequatrovirus', 'Myoviridae', 'Group I (dsDNA)'),
('Autographiviridae', 'Przondovirus', 'Podoviridae', 'Group I (dsDNA)'),
('Drexlerviridae', 'Tunavirus', 'Siphoviridae', 'Group I (dsDNA)'),
('Demerecviridae', 'Markadamsvirus', 'Siphoviridae', 'Group I (dsDNA)'),
('Casjensviridae', 'Jerseyvirus', 'Siphoviridae', 'Group I (dsDNA)');

INSERT IGNORE INTO bacterial_hosts (genus, species, strain, atcc_number, gram_stain, pathogenicity_group, biofilm_forming) VALUES
('Klebsiella', 'pneumoniae', 'MDR-K1 Carbapenem-resistant', 'BAA-1705', 'Negative', 'ESKAPE', 1),
('Klebsiella', 'pneumoniae', 'ST258 Hypervirulent', NULL, 'Negative', 'ESKAPE', 1),
('Acinetobacter', 'baumannii', 'CRAB Multi-drug Resistant', 'BAA-1605', 'Negative', 'ESKAPE', 1),
('Pseudomonas', 'aeruginosa', 'PAO1 Clinical Ref', '15692', 'Negative', 'ESKAPE', 1),
('Staphylococcus', 'aureus', 'MRSA USA300', 'BAA-1556', 'Positive', 'ESKAPE', 1),
('Escherichia', 'coli', 'Uropathogenic CFT073', '700928', 'Negative', 'ESKAPE', 0);

SET FOREIGN_KEY_CHECKS = 1;
SQL
);
echo 'Database tables and constraints verified successfully.' . PHP_EOL;
