<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

$countryFilter = trim($_GET['country'] ?? '');

$sql = "
    SELECT 
        g.*,
        (SELECT pmid FROM phage_publications pp WHERE pp.accession_version = g.accession_version LIMIT 1) as pmid,
        (SELECT COUNT(*) FROM genomic_features gf WHERE gf.accession_version = g.accession_version) as feature_count
    FROM genomes g
";

if ($countryFilter !== '') {
    $sql .= " WHERE g.country = " . $pdo->quote($countryFilter);
}

$sql .= " ORDER BY g.release_date DESC";
$genomes = $pdo->query($sql)->fetchAll();

$pageTitle = "Genomes - PhageDB";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Genomes</h4>
        <p class="text-muted small mb-0">Curated whole-genome records and clinical isolation metadata.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="export.php" class="btn btn-sm btn-outline-success rounded-pill px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
    </div>
</div>

<div class="filter-surface mb-4">
    <div class="search-input-group d-flex align-items-center">
        <i class="bi bi-search text-muted me-2"></i>
        <input type="text" id="genomeSearch" class="form-control form-control-sm" placeholder="Search by accession, phage name, host genus, isolation source..." autocomplete="off">
    </div>
</div>

<div class="table-surface">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="genomeTable">
            <thead>
                <tr>
                    <th>Accession / Phage Name</th>
                    <th>Bacterial Host</th>
                    <th>Genome Size</th>
                    <th>Isolation Source / Country</th>
                    <th>Release Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($genomes as $g): ?>
                    <tr class="genome-row" data-search="<?= strtolower(htmlspecialchars($g['accession_version'] . ' ' . $g['phage_name'] . ' ' . $g['host_genus'] . ' ' . $g['host_species'] . ' ' . ($g['isolation_source'] ?? '') . ' ' . $g['country'])) ?>">
                        <td>
                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars((string)$g['phage_name']) ?></span>
                            <div class="d-flex align-items-center gap-1 mt-1">
                                <a href="https://www.ncbi.nlm.nih.gov/nuccore/<?= urlencode((string)$g['accession_version']) ?>" target="_blank" class="badge badge-soft-primary text-decoration-none rounded-pill px-2">
                                    <?= htmlspecialchars((string)$g['accession_version']) ?> <i class="bi bi-box-arrow-up-right" style="font-size: 0.65rem;"></i>
                                </a>
                                <span class="badge badge-soft-secondary rounded-pill"><?= htmlspecialchars((string)$g['database_source']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="fst-italic fw-medium text-dark"><?= htmlspecialchars((string)$g['host_species']) ?></div>
                            <span class="small text-muted"><?= htmlspecialchars((string)$g['host_genus']) ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark"><?= number_format((float)$g['sequence_length_bp']) ?> bp</div>
                            <span class="badge badge-soft-secondary rounded-pill" style="font-size: 0.72rem;">
                                <?= htmlspecialchars((string)$g['completeness']) ?> - <?= htmlspecialchars((string)$g['topology']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="small fw-medium text-dark"><?= htmlspecialchars((string)($g['isolation_source'] ?? 'Environmental')) ?></div>
                            <span class="badge badge-soft-danger rounded-pill px-2 mt-1"><?= htmlspecialchars((string)$g['country']) ?></span>
                        </td>
                        <td>
                            <span class="small text-muted"><?= htmlspecialchars((string)$g['release_date']) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="phage_detail.php?accession=<?= urlencode((string)$g['accession_version']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                Details &rarr;
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("genomeSearch");
    const rows = document.querySelectorAll(".genome-row");

    input.addEventListener("input", function () {
        const query = input.value.toLowerCase().trim();
        rows.forEach(row => {
            const text = row.getAttribute("data-search") || "";
            row.style.display = (query === "" || text.includes(query)) ? "" : "none";
        });
    });
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>