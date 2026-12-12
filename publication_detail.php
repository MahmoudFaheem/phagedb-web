<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

$pmid = (int)($_GET['pmid'] ?? 0);
if ($pmid <= 0) { header("Location: publications.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM publications WHERE pmid = :pmid");
$stmt->execute([':pmid' => $pmid]);
$pub = $stmt->fetch();
if (!$pub) { die("Publication not found."); }

$phageStmt = $pdo->prepare("
    SELECT g.* FROM genomes g
    JOIN phage_publications pp ON g.accession_version = pp.accession_version
    WHERE pp.pmid = :pmid
    ORDER BY g.phage_name ASC
");
$phageStmt->execute([':pmid' => $pmid]);
$linkedPhages = $phageStmt->fetchAll();

$pageTitle = "Publication PMID " . $pub['pmid'];
require_once __DIR__ . '/../templates/header.php';
?>
<div class="mb-3">
    <a href="publications.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Literature Explorer</a>
</div>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">Publication Details</div>
            <div class="card-body">
                <h5 class="fw-bold mb-3"><?= htmlspecialchars($pub['title']) ?></h5>
                <table class="table table-sm">
                    <tr><th>PMID:</th><td><a href="https://pubmed.ncbi.nlm.nih.gov/<?= (int)$pub['pmid'] ?>/" target="_blank"><?= (int)$pub['pmid'] ?></a></td></tr>
                    <tr><th>Journal:</th><td><?= htmlspecialchars($pub['journal'] ?? 'N/A') ?></td></tr>
                    <tr><th>Year:</th><td><?= (int)$pub['publication_year'] ?></td></tr>
                    <tr><th>Primary App:</th><td><?= htmlspecialchars($pub['primary_application']) ?></td></tr>
                    <tr><th>Genomic Analysis:</th><td><span class="badge badge-genomic"><?= htmlspecialchars($pub['genomic_analysis_performed']) ?></span></td></tr>
                    <tr><th>Characterization:</th><td><span class="badge badge-phenotypic"><?= htmlspecialchars($pub['Characterization_and_morphological_analysis']) ?></span></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold">Linked Phages (<?= count($linkedPhages) ?>)</div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Accession</th><th>Phage Name</th><th>Target Host</th></tr></thead>
                    <tbody>
                        <?php foreach ($linkedPhages as $ph): ?>
                            <tr>
                                <td><a href="phage_detail.php?acc=<?= urlencode($ph['accession_version']) ?>" class="fw-bold"><?= htmlspecialchars($ph['accession_version']) ?></a></td>
                                <td><?= htmlspecialchars($ph['phage_name']) ?></td>
                                <td><em><?= htmlspecialchars($ph['host_species']) ?></em></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
