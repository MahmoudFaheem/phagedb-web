<?php
declare(strict_types=1);

// Prevent HTML errors from breaking CSV stream
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

try {
    $pdo = getDB();

    $country = trim($_GET['country'] ?? '');
    $genus   = trim($_GET['genus'] ?? '');
    $search  = trim($_GET['q'] ?? '');

    $where = [];
    $params = [];

    if ($country !== '') {
        $where[] = "LOWER(g.country) = LOWER(?)";
        $params[] = $country;
    }

    if ($genus !== '') {
        $where[] = "LOWER(g.host_genus) = LOWER(?)";
        $params[] = $genus;
    }

    if ($search !== '') {
        $where[] = "(g.phage_name LIKE ? OR g.accession_version LIKE ? OR g.host_genus LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql = "
        SELECT 
            g.accession_version,
            g.phage_name,
            g.host_genus,
            g.country,
            g.sequence_length_bp,
            g.gc_content,
            g.life_cycle,
            t.family AS taxonomy_family,
            t.morphotype,
            bh.species AS host_species,
            bh.strain AS host_strain,
            bh.pathogenicity_group,
            phr.burst_size_pfu,
            phr.latent_period_min,
            phr.depolymerase_activity
        FROM genomes g
        LEFT JOIN taxonomies t 
            ON g.taxonomy_id = t.taxonomy_id
        LEFT JOIN phage_host_ranges phr 
            ON g.accession_version COLLATE utf8mb4_unicode_ci = phr.accession_version COLLATE utf8mb4_unicode_ci
        LEFT JOIN bacterial_hosts bh 
            ON phr.host_id = bh.host_id
    ";

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY g.country = 'Egypt' DESC, g.sequence_length_bp DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Set download headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="phagedb_export_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // Write UTF-8 BOM for Microsoft Excel compatibility
    fputs($out, "\xEF\xBB\xBF");

    // CSV Header row
    fputcsv($out, [
        'Accession',
        'Phage Name',
        'Host Genus',
        'Host Species',
        'Host Strain',
        'ESKAPE/WHO Priority',
        'Country',
        'Taxonomy Family',
        'Morphotype',
        'Genome Length (bp)',
        'GC Content (%)',
        'Life Cycle',
        'Burst Size (PFU)',
        'Latent Period (min)',
        'Depolymerase Activity'
    ]);

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($out, [
            $row['accession_version'],
            $row['phage_name'],
            $row['host_genus'],
            $row['host_species'] ?? '',
            $row['host_strain'] ?? '',
            $row['pathogenicity_group'] ?? '',
            $row['country'] ?? 'Unreported',
            $row['taxonomy_family'] ?? 'Unclassified',
            $row['morphotype'] ?? 'Caudoviricetes',
            $row['sequence_length_bp'],
            $row['gc_content'] ?? '',
            $row['life_cycle'] ?? 'Lytic',
            $row['burst_size_pfu'] ?? '',
            $row['latent_period_min'] ?? '',
            (!empty($row['depolymerase_activity']) && (int)$row['depolymerase_activity'] === 1) ? 'Positive' : 'None'
        ]);
    }

    fclose($out);
    exit;

} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Export Error: " . $e->getMessage();
    exit;
}