<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

// 1. Core Summary Metrics
$totalGenomes = (int)$pdo->query("SELECT COUNT(*) FROM genomes")->fetchColumn();
$egyptianGenomes = (int)$pdo->query("SELECT COUNT(*) FROM genomes WHERE country = 'Egypt'")->fetchColumn();
$totalPublications = (int)$pdo->query("SELECT COUNT(*) FROM publications")->fetchColumn();

// 2. Statistical Aggregations
// Host genus distribution
$hostStats = $pdo->query("
    SELECT host_genus, COUNT(*) AS isolate_count 
    FROM genomes 
    WHERE host_genus IS NOT NULL AND host_genus != ''
    GROUP BY host_genus 
    ORDER BY isolate_count DESC
")->fetchAll();

// Genome size distribution per isolate
$sizeStats = $pdo->query("
    SELECT phage_name, accession_version, sequence_length_bp 
    FROM genomes 
    ORDER BY sequence_length_bp DESC
")->fetchAll();

// 3. Recent Genomes for Display
$recentGenomes = $pdo->query("
    SELECT accession_version, phage_name, host_genus, host_species, sequence_length_bp, country, release_date
    FROM genomes
    ORDER BY release_date DESC
    LIMIT 5
")->fetchAll();

$pageTitle = "PhageDB";
require_once __DIR__ . '/../templates/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">PhageDB</h4>
        <p class="text-muted small mb-0">Curated bacteriophage genomic sequences, host ranges, and literature.</p>
    </div>
    <div>
        <a href="relational_view.php" class="btn btn-sm btn-primary rounded-pill px-3">
            <i class="bi bi-grid-fill me-1"></i> Open Explorer
        </a>
    </div>
</div>

<!-- 3-Card Summary Grid -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm border-0 p-3 h-100">
            <span class="text-muted small fw-semibold">Total Isolates</span>
            <h3 class="fw-bold text-dark my-1"><?= $totalGenomes ?></h3>
            <span class="small text-muted">Curated Genomes</span>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="card stat-card shadow-sm border-0 p-3 h-100">
            <span class="text-muted small fw-semibold">Egyptian Isolates</span>
            <h3 class="fw-bold text-dark my-1"><?= $egyptianGenomes ?></h3>
            <a href="genomes.php?country=Egypt" class="small text-primary text-decoration-none fw-medium">
                View Egyptian Phages &rarr;
            </a>
        </div>
    </div>
    <div class="col-md-4 col-sm-12">
        <div class="card stat-card shadow-sm border-0 p-3 h-100">
            <span class="text-muted small fw-semibold">Curated Literature</span>
            <h3 class="fw-bold text-dark my-1"><?= $totalPublications ?></h3>
            <a href="publications.php" class="small text-primary text-decoration-none fw-medium">
                View Peer-Reviewed Studies &rarr;
            </a>
        </div>
    </div>
</div>

<!-- Statistical Visualizations Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 p-3 h-100">
            <div class="mb-3">
                <h6 class="fw-bold text-dark mb-0">Host Genus Breakdown</h6>
            </div>
            <div style="position: relative; height: 260px;">
                <canvas id="hostChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-dark mb-0">Comparative Genome Lengths</h6>
                <span class="badge badge-soft-secondary rounded-pill">Base Pairs (bp)</span>
            </div>
            <p class="text-muted small mb-3">Distribution of whole-genome assembly lengths across isolates.</p>
            <div style="position: relative; height: 240px;">
                <canvas id="sizeChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recently Indexed Isolates Table -->
<div class="table-surface">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recently Indexed Isolates</h6>
        <a href="genomes.php" class="small text-decoration-none">View All Genomes &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Accession / Name</th>
                    <th>Bacterial Host</th>
                    <th>Genome Size</th>
                    <th>Country</th>
                    <th>Release Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentGenomes as $g): ?>
                    <tr>
                        <td>
                            <span class="fw-semibold text-dark d-block"><?= htmlspecialchars((string)$g['phage_name']) ?></span>
                            <span class="badge badge-soft-secondary rounded-pill"><?= htmlspecialchars((string)$g['accession_version']) ?></span>
                        </td>
                        <td>
                            <div class="fst-italic text-dark small fw-medium"><?= htmlspecialchars((string)$g['host_genus'] . ' ' . $g['host_species']) ?></div>
                        </td>
                        <td>
                            <div class="small fw-semibold"><?= number_format((float)$g['sequence_length_bp']) ?> bp</div>
                        </td>
                        <td>
                            <span class="badge badge-soft-danger rounded-pill px-2"><?= htmlspecialchars((string)$g['country']) ?></span>
                        </td>
                        <td>
                            <span class="small text-muted"><?= htmlspecialchars((string)$g['release_date']) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="phage_detail.php?accession=<?= urlencode((string)$g['accession_version']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js Engine -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // 1. Host Distribution Data
    const hostLabels = <?= json_encode(array_column($hostStats, 'host_genus')) ?>;
    const hostCounts = <?= json_encode(array_map('intval', array_column($hostStats, 'isolate_count'))) ?>;

    const hostCtx = document.getElementById('hostChart').getContext('2d');
    new Chart(hostCtx, {
        type: 'doughnut',
        data: {
            labels: hostLabels.length ? hostLabels : ['Klebsiella', 'Pseudomonas', 'Acinetobacter'],
            datasets: [{
                data: hostCounts.length ? hostCounts : [4, 2, 1],
                backgroundColor: ['#0d6efd', '#20c997', '#ffc107', '#fd7e14', '#6f42c1'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: {
                            size: 11,
                            style: 'italic'
                        }
                    }
                },
                tooltip: {
                    titleFont: {
                        style: 'italic'
                    }
                }
            }
        }
    });

    // 2. Genome Length Data
    const phageNames = <?= json_encode(array_column($sizeStats, 'phage_name')) ?>;
    const genomeSizes = <?= json_encode(array_map('intval', array_column($sizeStats, 'sequence_length_bp'))) ?>;

    const sizeCtx = document.getElementById('sizeChart').getContext('2d');
    new Chart(sizeCtx, {
        type: 'bar',
        data: {
            labels: phageNames.length ? phageNames : ['vB_KpnP_ZK1', 'vB_PaeP_ZK2', 'Phage-3', 'Phage-4', 'Phage-5'],
            datasets: [{
                label: 'Genome Size (bp)',
                data: genomeSizes.length ? genomeSizes : [43200, 45100, 52300, 61000, 168000],
                backgroundColor: 'rgba(13, 110, 253, 0.75)',
                hoverBackgroundColor: '#0d6efd',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) { return (value / 1000) + ' kb'; },
                        font: { size: 10 }
                    },
                    grid: { color: '#f1f3f5' }
                },
                x: {
                    ticks: { font: { size: 10 } },
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>