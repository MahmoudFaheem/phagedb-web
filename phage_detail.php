<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

$accession = trim($_GET['accession'] ?? '');

if ($accession === '') {
    header("Location: relational_view.php");
    exit;
}

// 1. Fetch Core Genome & Taxonomy
$stmt = $pdo->prepare("
    SELECT 
        g.*,
        t.family AS taxonomy_family,
        t.subfamily AS taxonomy_subfamily,
        t.genus AS taxonomy_genus,
        t.morphotype,
        t.baltimore_group
    FROM genomes g
    LEFT JOIN taxonomies t ON g.taxonomy_id = t.taxonomy_id
    WHERE g.accession_version = ?
    LIMIT 1
");
$stmt->execute([$accession]);
$phage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$phage) {
    die("Error: Bacteriophage isolate " . htmlspecialchars($accession) . " not found in PhageDB.");
}

// 2. Fetch Bacterial Host Range
$hostsStmt = $pdo->prepare("
    SELECT 
        bh.*,
        phr.efficiency_of_plating,
        phr.burst_size_pfu,
        phr.latent_period_min,
        phr.depolymerase_activity
    FROM phage_host_ranges phr
    JOIN bacterial_hosts bh ON phr.host_id = bh.host_id
    WHERE phr.accession_version = ?
");
$hostsStmt->execute([$accession]);
$hosts = $hostsStmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Fetch Linked Peer-Reviewed Literature
$pubsStmt = $pdo->prepare("
    SELECT p.*
    FROM phage_publications pp
    JOIN publications p ON pp.pmid = p.pmid
    WHERE pp.accession_version = ?
");
$pubsStmt->execute([$accession]);
$linkedPubs = $pubsStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Fetch Genomic Features (Endolysins, Depolymerases, Holins)
$featStmt = $pdo->prepare("
    SELECT *
    FROM genomic_features
    WHERE accession_version = ?
    ORDER BY start_pos ASC
");
$featStmt->execute([$accession]);
$features = $featStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = htmlspecialchars($phage['phage_name']) . " - Detail View";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <a href="relational_view.php" class="btn btn-sm btn-outline-secondary rounded-pill mb-2">
            <i class="bi bi-arrow-left me-1"></i> Back to Explorer
        </a>
        <h3 class="fw-bold text-dark mb-0"><?= htmlspecialchars((string)$phage['phage_name']) ?></h3>
        <code class="text-primary fs-6"><?= htmlspecialchars((string)$phage['accession_version']) ?></code>
        <?php if (($phage['country'] ?? '') === 'Egypt'): ?>
            <span class="badge badge-soft-danger rounded-pill ms-2">Egypt Isolate</span>
        <?php endif; ?>
    </div>
    <div class="mt-3 mt-md-0 d-flex gap-2">
        <a href="https://www.ncbi.nlm.nih.gov/nuccore/<?= urlencode((string)$phage['accession_version']) ?>" target="_blank" class="btn btn-primary rounded-pill px-3 shadow-sm">
            NCBI GenBank <i class="bi bi-box-arrow-up-right ms-1"></i>
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Genomic & Isolation Specs -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm bg-white rounded-3 p-4 mb-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-dna me-2 text-primary"></i>Genomic Metrics</h6>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between px-0">
                    <span class="text-muted">Length</span>
                    <span class="fw-semibold"><?= number_format((float)$phage['sequence_length_bp']) ?> bp</span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                    <span class="text-muted">Topology / Completeness</span>
                    <span class="fw-semibold"><?= htmlspecialchars((string)($phage['topology'] ?? 'Linear')) ?> (<?= htmlspecialchars((string)($phage['completeness'] ?? 'Complete')) ?>)</span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                    <span class="text-muted">Isolation Source</span>
                    <span class="fw-semibold text-end"><?= htmlspecialchars((string)($phage['isolation_source'] ?? 'Environmental')) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                    <span class="text-muted">Origin / Country</span>
                    <span class="fw-semibold"><?= htmlspecialchars((string)($phage['country'] ?? 'Egypt')) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                    <span class="text-muted">Database Source</span>
                    <span class="badge badge-soft-secondary rounded-pill"><?= htmlspecialchars((string)($phage['database_source'] ?? 'GenBank')) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Column: Host Target, Literature, Features -->
    <div class="col-lg-8">
        <!-- Bacterial Host Susceptibility -->
        <div class="card border-0 shadow-sm bg-white rounded-3 p-4 mb-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-bullseye me-2 text-danger"></i>Host Spectrum Target</h6>
            <?php if (empty($hosts)): ?>
                <p class="text-muted small mb-0">No host range data currently mapped for this isolate.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.88rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Host Species & Strain</th>
                                <th>Priority</th>
                                <th>Gram Stain</th>
                                <th>Depolymerase</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hosts as $h): ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold fst-italic"><?= htmlspecialchars($h['genus'] . ' ' . $h['species']) ?></span>
                                        <span class="small text-muted d-block"><?= htmlspecialchars((string)$h['strain']) ?></span>
                                    </td>
                                    <td><span class="badge badge-soft-danger rounded-pill"><?= htmlspecialchars((string)$h['pathogenicity_group']) ?></span></td>
                                    <td><?= htmlspecialchars((string)$h['gram_stain']) ?></td>
                                    <td>
                                        <?= $h['depolymerase_activity'] ? '<span class="text-success fw-bold"><i class="bi bi-check-circle-fill"></i> Active</span>' : '<span class="text-muted">None</span>' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Linked Publications -->
        <div class="card border-0 shadow-sm bg-white rounded-3 p-4 mb-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-journal-text me-2 text-success"></i>Linked Publications</h6>
            <?php if (empty($linkedPubs)): ?>
                <p class="text-muted small mb-0">No direct PubMed records mapped to this accession.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($linkedPubs as $lp): ?>
                        <div class="list-group-item px-0 py-3">
                            <h6 class="fw-bold mb-1" style="font-size: 0.95rem; line-height: 1.4;"><?= htmlspecialchars((string)$lp['title']) ?></h6>
                            <p class="small text-muted mb-2"><em><?= htmlspecialchars((string)$lp['journal']) ?></em> (<?= htmlspecialchars((string)$lp['publication_year']) ?>)</p>
                            <div class="btn-group">
                                <a href="https://pubmed.ncbi.nlm.nih.gov/<?= urlencode((string)$lp['pmid']) ?>/" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" style="font-size: 0.78rem;">
                                    PubMed: <?= htmlspecialchars((string)$lp['pmid']) ?> <i class="bi bi-box-arrow-up-right ms-1"></i>
                                </a>
                                <?php if (!empty($lp['doi'])): ?>
                                    <a href="https://doi.org/<?= urlencode((string)$lp['doi']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 ms-1" style="font-size: 0.78rem;">
                                        DOI <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Therapeutic Features -->
        <div class="card border-0 shadow-sm bg-white rounded-3 p-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-shield-shaded me-2 text-info"></i>Therapeutic Enzymes & Features</h6>
            <?php if (empty($features)): ?>
                <p class="text-muted small mb-0">No genomic features annotated for this record.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" style="font-size: 0.88rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Feature</th>
                                <th>Gene</th>
                                <th>Coordinates</th>
                                <th>Catalytic Domain</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($features as $f): ?>
                                <tr>
                                    <td><span class="badge badge-soft-primary rounded-pill"><?= htmlspecialchars((string)$f['feature_type']) ?></span></td>
                                    <td><code><?= htmlspecialchars((string)$f['gene_symbol']) ?></code></td>
                                    <td><?= $f['start_pos'] ?>..<?= $f['end_pos'] ?> (<?= $f['strand'] ?>)</td>
                                    <td class="small text-muted"><?= htmlspecialchars((string)($f['catalytic_domain'] ?? 'N/A')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>