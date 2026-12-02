<?php
session_start();

if (
    empty($_SESSION['admin_id']) ||
    empty($_SESSION['access_token'])
) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/supabase.php';

// =====================================
// FUNGSI KONEKSI SUPABASE
// =====================================

function testimonialRequest($method, $endpoint, $data = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $endpoint;

    $headers = [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . $_SESSION['access_token'],
        'Content-Type: application/json',
        'Accept: application/json',
        'Prefer: return=representation'
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'error' => $error,
            'status' => 0
        ];
    }

    curl_close($ch);

    $result = json_decode($response, true);

    if ($status >= 400) {
        return [
            'error' => $result,
            'status' => $status
        ];
    }

    return [
        'data' => $result,
        'status' => $status
    ];
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================
// PROSES TAMBAH, EDIT, DAN HAPUS
// =====================================

$formMessage = '';
$formMessageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // HAPUS TESTIMONI
    if ($action === 'delete') {

        $id = $_POST['testimonial_id'] ?? '';

        if ($id !== '') {
            $result = testimonialRequest(
                'DELETE',
                'testimonials?id=eq.' . urlencode($id)
            );

            if (isset($result['error'])) {
                $formMessage = 'Gagal menghapus testimoni.';
                $formMessageType = 'error';
            } else {
                header('Location: testimoni.php?success=deleted');
                exit;
            }
        }

    // TAMBAH ATAU EDIT TESTIMONI
    } elseif ($action === 'save') {

        $id = $_POST['testimonial_id'] ?? '';

        $customerName = trim($_POST['customer_name'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $rating = (int) ($_POST['rating'] ?? 5);
        $isVisible = isset($_POST['is_visible']);

        if ($customerName === '' || $message === '') {
            $formMessage = 'Nama pelanggan dan isi testimoni wajib diisi.';
            $formMessageType = 'error';

        } elseif ($rating < 1 || $rating > 5) {
            $formMessage = 'Rating harus antara 1 sampai 5.';
            $formMessageType = 'error';

        } else {

            $testimonialData = [
                'customer_name' => $customerName,
                'message' => $message,
                'rating' => $rating,
                'is_visible' => $isVisible
            ];

            if ($id !== '') {
                $result = testimonialRequest(
                    'PATCH',
                    'testimonials?id=eq.' . urlencode($id),
                    $testimonialData
                );
            } else {
                $result = testimonialRequest(
                    'POST',
                    'testimonials',
                    $testimonialData
                );
            }

            if (isset($result['error'])) {
                $formMessage = 'Gagal menyimpan testimoni. Periksa izin akses Supabase dan coba lagi.';
                $formMessageType = 'error';
            } else {
                header('Location: testimoni.php?success=saved');
                exit;
            }
        }
    }
}

// =====================================
// PESAN BERHASIL
// =====================================

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'saved') {
        $formMessage = 'Testimoni berhasil disimpan!';
    } elseif ($_GET['success'] === 'deleted') {
        $formMessage = 'Testimoni berhasil dihapus!';
    }
}

// =====================================
// AMBIL DATA TESTIMONI
// =====================================

$result = testimonialRequest(
    'GET',
    'testimonials?select=*&order=created_at.desc'
);

$testimonials = [];

if (isset($result['error'])) {
    $listMessage = 'Gagal mengambil testimoni. Periksa koneksi dan izin akses Supabase.';
} else {
    $testimonials = $result['data'] ?? [];
    $listMessage = empty($testimonials) ? 'Belum ada testimoni.' : '';
}

// =====================================
// DATA UNTUK EDIT
// =====================================

$editItem = null;
$editId = $_GET['edit'] ?? '';

if ($editId !== '') {
    foreach ($testimonials as $item) {
        if ((string) $item['id'] === (string) $editId) {
            $editItem = $item;
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Testimoni - Tatamu Cafe</title>

    <link rel="stylesheet" href="testimoni.css">
    <link rel="stylesheet" href="sidebar.css">
</head>

<body>

    <aside class="sidebar">

        <div class="brand">
            <img
                class="brand-logo"
                src="../assets/tatamu-logo-horizontal-kuning.png"
                alt="Tatamu Cafe, Gelato, Workspace"
            >
            <p>ADMIN PANEL</p>
        </div>

        <nav>
            <a href="dashboard.php">
                <span class="nav-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="menu.php">
                <span class="nav-icon">☕</span>
                <span>Kelola Menu</span>
            </a>

            <a href="blog.php">
                <span class="nav-icon">✎</span>
                <span>Kelola Blog</span>
            </a>

            <a href="gallery.php">
                <span class="nav-icon">▧</span>
                <span>Galeri</span>
            </a>

            <a href="testimoni.php" class="active">
                <span class="nav-icon">☆</span>
                <span>Testimoni</span>
            </a>

            <a href="settings.php">
                <span class="nav-icon">⚙</span>
                <span>Pengaturan Cafe</span>
            </a>
        </nav>

        <a href="../index.php" class="back">
            ← Kembali ke Website
        </a>

    </aside>


    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Kelola Testimoni</h1>
                <p>Kelola ulasan dan pengalaman pelanggan Tatamu Cafe.</p>
            </div>

            <a href="logout.php" class="logout-button" style="text-decoration:none;">
                Keluar
            </a>
        </header>


        <!-- FORM TESTIMONI -->

        <section class="form-card">

            <h2 id="formTitle">
                <?= $editItem ? 'Edit Testimoni' : 'Tambah Testimoni' ?>
            </h2>

            <form method="POST" action="testimoni.php">

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="testimonial_id"
                    value="<?= e($editItem['id'] ?? '') ?>"
                >

                <label for="customerName">Nama Pelanggan</label>

                <input
                    type="text"
                    id="customerName"
                    name="customer_name"
                    placeholder="Nama pelanggan"
                    value="<?= e($editItem['customer_name'] ?? '') ?>"
                    required
                >


                <label for="message">Isi Testimoni</label>

                <textarea
                    id="message"
                    name="message"
                    placeholder="Tuliskan ulasan pelanggan..."
                    required
                ><?= e($editItem['message'] ?? '') ?></textarea>


                <label for="rating">Rating</label>

                <select id="rating" name="rating" required>

                    <?php for ($i = 5; $i >= 1; $i--): ?>

                        <option
                            value="<?= $i ?>"
                            <?= (isset($editItem['rating']) && (int) $editItem['rating'] === $i) ? 'selected' : '' ?>
                        >
                            <?= $i ?> Bintang
                        </option>

                    <?php endfor; ?>

                </select>


                <label class="checkbox-label">

                    <input
                        type="checkbox"
                        name="is_visible"
                        id="isVisible"
                        value="1"
                        <?= (!$editItem || !empty($editItem['is_visible'])) ? 'checked' : '' ?>
                    >

                    Tampilkan di website

                </label>


                <div class="form-buttons">

                    <button type="submit" id="saveButton">
                        <?= $editItem ? 'Simpan Perubahan' : 'Simpan Testimoni' ?>
                    </button>

                    <?php if ($editItem): ?>

                        <a href="testimoni.php" id="cancelButton">
                            Batal Edit
                        </a>

                    <?php endif; ?>

                </div>

                <?php if ($formMessage): ?>

                    <p
                        id="formMessage"
                        style="color: <?= $formMessageType === 'error' ? '#c0392b' : '#27834a' ?>;"
                    >
                        <?= e($formMessage) ?>
                    </p>

                <?php endif; ?>

            </form>

        </section>


        <!-- DAFTAR TESTIMONI -->

        <section class="list-card">

            <div class="list-header">

                <h2>Daftar Testimoni</h2>

                <a href="testimoni.php" id="refreshButton">
                    Muat Ulang
                </a>

            </div>


            <p id="listMessage">
                <?= e($listMessage) ?>
            </p>


            <div id="testimonialList">

                <?php foreach ($testimonials as $item): ?>

                    <div class="testimonial-item">

                        <h3>
                            <?= e($item['customer_name'] ?? '') ?>
                        </h3>


                        <div class="rating">
                            <?php
                            $starRating = max(0, min(5, (int) ($item['rating'] ?? 0)));
                            echo str_repeat('★', $starRating);
                            echo str_repeat('☆', 5 - $starRating);
                            ?>
                        </div>


                        <p>
                            <?= nl2br(e($item['message'] ?? '')) ?>
                        </p>


                        <p>
                            Status:
                            <?= !empty($item['is_visible']) ? 'Ditampilkan' : 'Disembunyikan' ?>
                        </p>


                        <div class="testimonial-actions">

                            <a
                                href="testimoni.php?edit=<?= urlencode($item['id']) ?>"
                                class="edit-button"
                            >
                                Edit
                            </a>


                            <form
                                method="POST"
                                action="testimoni.php"
                                onsubmit="return confirm('Yakin ingin menghapus testimoni ini?')"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="testimonial_id"
                                    value="<?= e($item['id']) ?>"
                                >

                                <button
                                    type="submit"
                                    class="delete-button"
                                >
                                    Hapus
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    </main>

</body>
</html>