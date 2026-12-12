<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'PhageDB Curated Platform' ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom UI Theme -->
    <link rel="stylesheet" href="assets/css/modern_ui.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top py-2 mb-4">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <span class="p-1 px-2 rounded-2 bg-primary text-white me-2" style="font-size: 0.9rem;"><i class="bi bi-virus"></i></span>
            PhageDB 
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto ms-3 mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-grid-1x2 me-1"></i>Overview</a></li>
                <li class="nav-item"><a class="nav-link" href="relational_view.php"><i class="bi bi-diagram-3 me-1"></i>Phage Explorer</a></li>
                <li class="nav-item"><a class="nav-link" href="genomes.php"><i class="bi bi-dna me-1"></i>Genomes</a></li>
                <li class="nav-item"><a class="nav-link" href="publications.php"><i class="bi bi-journal-text me-1"></i>Literature</a></li>
            </ul>
            
        </div>
    </div>
</nav>
<main class="container-fluid px-4 pb-5">