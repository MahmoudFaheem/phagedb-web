<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

$sql = "
    SELECT 
        p.*,
        (SELECT COUNT(*) FROM phage_publications pp WHERE pp.pmid = p.pmid) AS linked_phages,
        (SELECT pp.accession_version FROM phage_publications pp WHERE pp.pmid = p.pmid LIMIT 1) AS linked_accession
    FROM publications p
    ORDER BY p.publication_year DESC, p.pmid DESC
";

$publications = $pdo->query($sql)->fetchAll();

$pageTitle = "PhageDB";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">PhageDB</h4>
        <p class="text-muted small mb-0">Peer-reviewed literature, clinical characterization, and genomic publications.</p>
    </div>
    <div>
        <span class="badge badge-soft-primary px-3 py-2 rounded-pill">
            <i class="bi bi-journal-check me-1"></i> <?= count($publications) ?> Curated Studies
        </span>
    </div>
</div>

<div class="filter-surface mb-4">
    <div class="search-input-group d-flex align-items-center">
        <i class="bi bi-search text-muted me-2"></i>
        <input type="text" id="litSearch" class="form-control form-control-sm" placeholder="Search by article title, PMID, application, or year..." autocomplete="off">
    </div>
</div>

<div class="table-surface">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="litTable">
            <thead>
                <tr>
                    <th style="width: 140px;">PMID / Year</th>
                    <th>Publication Title</th>
                    <th class="text-center" style="width: 180px;">Sequence Reported</th>
                    <th class="text-center" style="width: 150px;">Linked Isolate</th>
                    <th class="text-end" style="width: 150px;">Publication</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($publications as $pub): ?>
                    <tr class="lit-row" data-search="<?= strtolower(htmlspecialchars($pub['title'] . ' ' . $pub['pmid'] . ' ' . $pub['publication_year'] . ' ' . ($pub['primary_application'] ?? '') . ' ' . ($pub['doi'] ?? ''))) ?>">
                        <td>
                            <span class="fw-bold text-dark d-block">PMID: <?= htmlspecialchars((string)$pub['pmid']) ?></span>
                            <span class="badge badge-soft-secondary rounded-pill" style="font-size: 0.72rem;"><?= htmlspecialchars((string)$pub['publication_year']) ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark mb-1" style="font-size: 0.95rem; line-height: 1.35;">
                                <?= htmlspecialchars((string)$pub['title']) ?>
                            </div>
                            <div class="d-flex gap-1 mt-1">
                                <span class="badge badge-soft-primary rounded-pill" style="font-size: 0.7rem;"><?= htmlspecialchars((string)($pub['primary_application'] ?? 'Human Health')) ?></span>
                                <span class="badge badge-soft-secondary rounded-pill" style="font-size: 0.7rem;"><?= htmlspecialchars((string)($pub['field_applications'] ?? 'Basic Research')) ?></span>
                            </div>
                        </td>
                        <td class="text-center">
                            <?php if (strcasecmp((string)($pub['genome_sequence_reported'] ?? 'Yes'), 'Yes') === 0): ?>
                                <span class="badge badge-soft-success rounded-pill px-3 py-1">
                                    <i class="bi bi-check-circle me-1"></i>Yes
                                </span>
                            <?php else: ?>
                                <span class="badge badge-soft-secondary rounded-pill px-3 py-1">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if (!empty($pub['linked_accession'])): ?>
                                <a href="phage_detail.php?accession=<?= urlencode((string)$pub['linked_accession']) ?>" class="badge badge-soft-primary text-decoration-none rounded-pill px-3 py-1">
                                    <i class="bi bi-virus me-1"></i><?= htmlspecialchars((string)$pub['linked_accession']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">None linked</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="btn-group">
                                <a href="https://pubmed.ncbi.nlm.nih.gov/<?= urlencode((string)$pub['pmid']) ?>/" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                                    PubMed <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                                <?php if (!empty($pub['doi'])): ?>
                                    <a href="https://doi.org/<?= urlencode((string)$pub['doi']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1 ms-1" style="font-size: 0.75rem;">
                                        DOI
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
    const input = document.getElementById("litSearch");
    const rows = document.querySelectorAll(".lit-row");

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