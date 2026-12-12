<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

$sql = "
    SELECT 
        g.accession_version,
        g.phage_name,
        g.sequence_length_bp,
        g.topology,
        g.country,
        t.family AS taxonomy_family,
        t.genus AS taxonomy_genus,
        t.morphotype,
        bh.genus AS host_genus,
        bh.species AS host_species,
        bh.strain AS host_strain,
        bh.pathogenicity_group,
        phr.efficiency_of_plating,
        phr.burst_size_pfu,
        phr.latent_period_min,
        phr.depolymerase_activity,
        (SELECT COUNT(*) 
         FROM genomic_features gf 
         WHERE gf.accession_version COLLATE utf8mb4_unicode_ci = g.accession_version COLLATE utf8mb4_unicode_ci
        ) AS feature_count,
        (SELECT COUNT(*) 
         FROM phage_publications pp 
         WHERE pp.accession_version COLLATE utf8mb4_unicode_ci = g.accession_version COLLATE utf8mb4_unicode_ci
        ) AS pub_count,
        (SELECT pp.pmid 
         FROM phage_publications pp 
         WHERE pp.accession_version COLLATE utf8mb4_unicode_ci = g.accession_version COLLATE utf8mb4_unicode_ci 
         LIMIT 1
        ) AS linked_pmid,
        (SELECT p.doi 
         FROM phage_publications pp 
         JOIN publications p ON pp.pmid COLLATE utf8mb4_unicode_ci = p.pmid COLLATE utf8mb4_unicode_ci
         WHERE pp.accession_version COLLATE utf8mb4_unicode_ci = g.accession_version COLLATE utf8mb4_unicode_ci 
         LIMIT 1
        ) AS linked_doi
    FROM genomes g
    LEFT JOIN taxonomies t ON g.taxonomy_id = t.taxonomy_id
    LEFT JOIN phage_host_ranges phr ON g.accession_version COLLATE utf8mb4_unicode_ci = phr.accession_version COLLATE utf8mb4_unicode_ci
    LEFT JOIN bacterial_hosts bh ON phr.host_id = bh.host_id
    ORDER BY g.country = 'Egypt' DESC, g.sequence_length_bp DESC
";

$records = $pdo->query($sql)->fetchAll();

$pageTitle = "PhageDB";
require_once __DIR__ . '/../templates/header.php';
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">PhageDB</h4>
    </div>
    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
        <span class="badge badge-soft-primary px-3 py-2 rounded-pill">
            <i class="bi bi-layers-fill me-1"></i> <?= count($records) ?> Curated Isolates
        </span>
        <a href="export.php" id="exportBtn" class="btn btn-sm btn-outline-success rounded-pill px-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
    </div>
</div>

<!-- Interactive Search & Filter Surface -->
<div class="filter-surface mb-4">
    <div class="row g-2 align-items-center">
        <!-- Live Instant Search -->
        <div class="col-md-5">
            <div class="search-input-group d-flex align-items-center">
                <i class="bi bi-search text-muted me-2"></i>
                <input type="text" id="liveSearchInput" class="form-control form-control-sm" placeholder="Search accession, phage name, host genus..." autocomplete="off">
            </div>
        </div>
        
        <!-- Filter Chips -->
        <div class="col-md-7 d-flex flex-wrap align-items-center gap-2 justify-content-md-end">
            <span class="small text-muted fw-semibold me-1">Quick Filters:</span>
            <div class="filter-chip active" data-filter="all">All</div>
            <div class="filter-chip" data-filter="egypt"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Egypt Isolates</div>
            <div class="filter-chip" data-filter="klebsiella">Klebsiella</div>
            <div class="filter-chip" data-filter="depolymerase"><i class="bi bi-shield-check text-success me-1"></i>Anti-Biofilm</div>
        </div>
    </div>
</div>

<!-- Modernized Data Surface -->
<div class="table-surface">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="phageTable">
            <thead>
                <tr>
                    <th>Bacteriophage / Accession</th>
                    <th>Bacterial Host Target</th>
                    <th>Enzymatic Assets</th>
                    <th class="text-end">Curated Links</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $r): ?>
                    <tr class="phage-row" 
                        data-country="<?= strtolower((string)$r['country']) ?>" 
                        data-genus="<?= strtolower((string)($r['host_genus'] ?? '')) ?>" 
                        data-depo="<?= $r['depolymerase_activity'] ? '1' : '0' ?>"
                        data-search="<?= strtolower(htmlspecialchars($r['phage_name'] . ' ' . $r['accession_version'] . ' ' . ($r['host_genus'] ?? '') . ' ' . ($r['taxonomy_family'] ?? '') . ' ' . ($r['linked_pmid'] ?? ''))) ?>">
                        
                        <!-- Phage Identity -->
                        <td>
                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars((string)$r['phage_name']) ?></span>
                            <div class="d-flex align-items-center gap-1 mt-1">
                                <a href="https://www.ncbi.nlm.nih.gov/nuccore/<?= urlencode((string)$r['accession_version']) ?>" target="_blank" class="badge badge-soft-secondary text-decoration-none rounded-pill px-2">
                                    <?= htmlspecialchars((string)$r['accession_version']) ?> <i class="bi bi-box-arrow-up-right" style="font-size: 0.65rem;"></i>
                                </a>
                                <?php if ($r['country'] === 'Egypt'): ?>
                                    <span class="badge badge-soft-danger rounded-pill px-2">Egypt</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        

                        <!-- Bacterial Host -->
                        <td>
                            <?php if ($r['host_genus']): ?>
                                <div class="fst-italic fw-semibold text-dark small"><?= htmlspecialchars($r['host_genus'] . ' ' . $r['host_species']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars((string)$r['host_strain']) ?></div>
                                <span class="badge badge-soft-danger rounded-pill mt-1" style="font-size: 0.68rem;"><?= htmlspecialchars((string)$r['pathogenicity_group']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small fst-italic">Pending Host Assay</span>
                            <?php endif; ?>
                        </td>

                        

                        <!-- Therapeutic Enzymes -->
                        <td>
                            <span class="badge badge-soft-primary rounded-pill px-2">
                                <i class="bi bi-shield-shaded me-1"></i><?= $r['feature_count'] ?> Lytic Enzymes
                            </span>
                            <?php if ($r['depolymerase_activity']): ?>
                                <div class="small text-success fw-medium mt-1">
                                    <i class="bi bi-check2-circle me-1"></i>Depolymerase (+)
                                </div>
                            <?php endif; ?>
                        </td>

                        <!-- Curated Links (PubMed Paper & DOI) -->
                        <td class="text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                <?php if (!empty($r['linked_pmid'])): ?>
                                    <a href="https://pubmed.ncbi.nlm.nih.gov/<?= urlencode((string)$r['linked_pmid']) ?>/" 
                                       target="_blank" 
                                       class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" 
                                       style="font-size: 0.78rem;" 
                                       title="Read peer-reviewed publication on PubMed">
                                        <i class="bi bi-journal-text me-1"></i>PubMed: <?= htmlspecialchars((string)$r['linked_pmid']) ?> <i class="bi bi-arrow-up-right" style="font-size: 0.65rem;"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if (!empty($r['linked_doi'])): ?>
                                    <a href="https://doi.org/<?= urlencode((string)$r['linked_doi']) ?>" 
                                       target="_blank" 
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" 
                                       style="font-size: 0.75rem;" 
                                       title="Journal publisher page via DOI">
                                        DOI <i class="bi bi-box-arrow-up-right" style="font-size: 0.65rem;"></i>
                                    </a>
                                <?php endif; ?>

                                
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("liveSearchInput");
    const chips = document.querySelectorAll(".filter-chip");
    const rows = document.querySelectorAll(".phage-row");
    const exportBtn = document.getElementById("exportBtn");

    let currentFilter = "all";

    function applyFilter() {
        const query = searchInput.value.toLowerCase().trim();

        rows.forEach(row => {
            const rowText = row.getAttribute("data-search") || "";
            const country = row.getAttribute("data-country") || "";
            const genus = row.getAttribute("data-genus") || "";
            const depo = row.getAttribute("data-depo") || "0";

            let matchesChip = true;
            if (currentFilter === "egypt") matchesChip = (country === "egypt");
            else if (currentFilter === "klebsiella") matchesChip = (genus.includes("klebsiella"));
            else if (currentFilter === "depolymerase") matchesChip = (depo === "1");

            const matchesSearch = query === "" || rowText.includes(query);

            if (matchesChip && matchesSearch) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });

        if (exportBtn) {
            exportBtn.href = "export.php?filter=" + currentFilter + "&q=" + encodeURIComponent(query);
        }
    }

    searchInput.addEventListener("input", applyFilter);

    chips.forEach(chip => {
        chip.addEventListener("click", function () {
            chips.forEach(c => c.classList.remove("active"));
            this.classList.add("active");
            currentFilter = this.getAttribute("data-filter");
            applyFilter();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>