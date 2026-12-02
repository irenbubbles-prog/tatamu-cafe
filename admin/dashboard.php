<?php
session_start();

if (empty($_SESSION['admin_id']) || empty($_SESSION['access_token'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/functions.php';

function getAdminCount($table) {
    $result = getSupabaseData(
        $table,
        'select=id'
    );

    return is_array($result) && !isset($result['error'])
        ? count($result)
        : 0;
}

$menuCount = getAdminCount('menu_items');
$blogCount = getAdminCount('blogs');
$galleryCount = getAdminCount('gallery');
$testimonialCount = getAdminCount('testimonials');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | Tatamu Cafe</title>
    <link rel="stylesheet" href="dashboard.css?v=10">
    <link rel="stylesheet" href="sidebar.css?v=10">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <div class="brand">
            <img class="brand-logo" src="../assets/tatamu-logo-horizontal-kuning.png" alt="Tatamu Cafe, Gelato, Workspace">
            <p>ADMIN PANEL</p>
        </div>

        <nav>
            <a href="dashboard.php" class="active">
                <span class="nav-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="menu.php"><span class="nav-icon">☕</span><span>Kelola Menu</span></a>
            <a href="blog.php"><span class="nav-icon">✎</span><span>Kelola Blog</span></a>
            <a href="gallery.php"><span class="nav-icon">▧</span><span>Galeri</span></a>
            <a href="testimoni.php"><span class="nav-icon">☆</span><span>Testimoni</span></a>
            <a href="settings.php"><span class="nav-icon">⚙</span><span>Pengaturan Cafe</span></a>
        </nav>

        <a href="../index.php" class="back">← Kembali ke Website</a>
    </aside>

    <main class="main-content" id="overview">

        <header class="topbar">
            <div>
                <p class="top-label">ADMIN PANEL</p>
                <h1>Dashboard</h1>
            </div>

            <div class="admin-info">
                <div class="avatar">A</div>
                <div>
                    <strong>Administrator</strong>
                    <p>Admin Tatamu</p>
                </div>
                <a href="logout.php" class="logout-button">Keluar</a>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <p class="welcome-label">SELAMAT DATANG</p>
                <h2>Halo, Admin! 👋</h2>
                <p>Kelola konten website Tatamu Cafe & Gelato dari sini.</p>
            </div>
            <div class="welcome-decoration">T</div>
        </section>

        <section class="stats-section">
            <div class="section-heading">
                <div>
                    <h2>Ringkasan Website</h2>
                    <p>Jumlah konten yang tersimpan di database.</p>
                </div>

                <a href="dashboard.php" id="refreshButton">↻ Refresh</a>
            </div>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-icon coffee">☕</div>
                    <p>Total Menu</p>
                    <h3><?= $menuCount ?></h3>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blog">✎</div>
                    <p>Total Blog</p>
                    <h3><?= $blogCount ?></h3>
                </div>

                <div class="stat-card">
                    <div class="stat-icon gallery">▧</div>
                    <p>Total Galeri</p>
                    <h3><?= $galleryCount ?></h3>
                </div>

                <div class="stat-card">
                    <div class="stat-icon review">☆</div>
                    <p>Total Testimoni</p>
                    <h3><?= $testimonialCount ?></h3>
                </div>

            </div>
        </section>

        <footer>
            © 2026 Tatamu Cafe & Gelato. Admin Panel.
        </footer>

    </main>
</div>

</body>
</html>
