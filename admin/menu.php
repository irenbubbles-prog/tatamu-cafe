<?php
require_once __DIR__ . '/../config/session.php';
session_start();

if (empty($_SESSION['admin_id']) || empty($_SESSION['access_token'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/supabase.php';

// =====================================
// FUNGSI REQUEST KE SUPABASE
// =====================================

function supabaseRequest($method, $endpoint, $data = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $endpoint;

    $headers = [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . $_SESSION['access_token'],
        'Content-Type: application/json',
        'Accept: application/json'
    ];

    if ($method === 'POST' || $method === 'PATCH') {
        $headers[] = 'Prefer: return=representation';
    }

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
        return ['error' => $error];
    }

    curl_close($ch);

    $result = json_decode($response, true);

    if ($status >= 400) {
        return [
            'error' => $result['message'] ?? $result['details'] ?? 'Permintaan gagal.',
            'status' => $status
        ];
    }

    return $result;
}

// =====================================
// FUNGSI UPLOAD FOTO MENU
// =====================================

function uploadMenuImage($file) {

    if (
        empty($file['tmp_name']) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        return ['error' => 'File foto tidak valid.'];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'Ukuran foto maksimal 5 MB.'];
    }

    $imageInfo = getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        return ['error' => 'File harus berupa gambar yang valid.'];
    }

    $mime = $imageInfo['mime'];

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($extensions[$mime])) {
        return ['error' => 'Format foto harus JPG, PNG, atau WebP.'];
    }

    $extension = $extensions[$mime];

    $fileName = 'menu-' . time() . '-' .
        bin2hex(random_bytes(8)) . '.' . $extension;

    $fileContent = file_get_contents($file['tmp_name']);

    if ($fileContent === false) {
        return ['error' => 'Gagal membaca file foto.'];
    }

    $url = rtrim(SUPABASE_URL, '/') .
        '/storage/v1/object/gallery/' . rawurlencode($fileName);

    $headers = [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . $_SESSION['access_token'],
        'Content-Type: ' . $mime,
        'x-upsert: false'
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $fileContent,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 60
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        return ['error' => $error];
    }

    if ($status < 200 || $status >= 300) {
        $result = json_decode($response, true);

        return [
            'error' => $result['message'] ?? $result['error'] ?? $response
        ];
    }

    $publicUrl = rtrim(SUPABASE_URL, '/') .
        '/storage/v1/object/public/gallery/' . rawurlencode($fileName);

    return ['url' => $publicUrl];
}

// =====================================
// FUNGSI FORMAT HTML
// =====================================

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================
// PESAN
// =====================================

$message = '';
$messageType = '';

// =====================================
// AMBIL KATEGORI
// =====================================

$categories = supabaseRequest(
    'GET',
    'categories?select=id,name&order=name.asc'
);

if (isset($categories['error'])) {
    $errorMessage = $categories['error'];
    $categories = [];

    $message = 'Gagal memuat kategori: ' . $errorMessage;
    $messageType = 'error';
}

// =====================================
// PROSES FORM
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // =================================
    // TAMBAH / EDIT MENU
    // =================================

    if ($action === 'save') {

        $menuId = trim($_POST['menu_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $categoryId = trim($_POST['category_id'] ?? '');
        $price = $_POST['price'] ?? '';
        $description = trim($_POST['description'] ?? '');

        // Pertahankan foto lama jika tidak ada foto baru.
        $imageUrl = trim($_POST['current_image_url'] ?? '');

        // UPLOAD FOTO BARU
        if (
            isset($_FILES['image_file']) &&
            !empty($_FILES['image_file']['name'])
        ) {

            if ($_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
                $message = 'Gagal mengunggah foto. Periksa ukuran dan file yang dipilih.';
                $messageType = 'error';

            } else {

                $uploadResult = uploadMenuImage($_FILES['image_file']);

                if (isset($uploadResult['error'])) {
                    $message = 'Gagal upload foto: ' . $uploadResult['error'];
                    $messageType = 'error';

                } else {
                    $imageUrl = $uploadResult['url'];
                }
            }
        }

        // VALIDASI DAN SIMPAN MENU
        if ($messageType === 'error') {

            // Hentikan penyimpanan jika upload foto gagal.

        } elseif (
            $name === '' ||
            $categoryId === '' ||
            !is_numeric($price) ||
            (float) $price < 0
        ) {

            $message = 'Lengkapi nama, kategori, dan harga dengan benar.';
            $messageType = 'error';

        } else {

            $menuData = [
                'name' => $name,
                'category_id' => $categoryId,
                'price' => (float) $price,
                'description' => $description,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
                'is_best_seller' => isset($_POST['best_seller']),
                'is_available' => isset($_POST['available'])
            ];

            if ($menuId !== '') {

                // UPDATE MENU
                $result = supabaseRequest(
                    'PATCH',
                    'menu_items?id=eq.' . urlencode($menuId),
                    $menuData
                );

                $successMessage = 'Menu berhasil diperbarui!';

            } else {

                // TAMBAH MENU
                $result = supabaseRequest(
                    'POST',
                    'menu_items',
                    $menuData
                );

                $successMessage = 'Menu berhasil ditambahkan!';
            }

            if (isset($result['error'])) {
                $message = 'Gagal menyimpan menu: ' . $result['error'];
                $messageType = 'error';

            } else {
                $message = $successMessage;
                $messageType = 'success';
            }
        }
    }

    // =================================
    // HAPUS MENU
    // =================================

    if ($action === 'delete') {

        $menuId = trim($_POST['menu_id'] ?? '');

        if ($menuId !== '') {

            $result = supabaseRequest(
                'DELETE',
                'menu_items?id=eq.' . urlencode($menuId)
            );

            if (isset($result['error'])) {
                $message = 'Gagal menghapus menu: ' . $result['error'];
                $messageType = 'error';

            } else {
                $message = 'Menu berhasil dihapus!';
                $messageType = 'success';
            }
        }
    }
}

// =====================================
// AMBIL DAFTAR MENU
// =====================================

$menus = supabaseRequest(
    'GET',
    'menu_items?select=id,name,price,description,image_url,is_best_seller,is_available,category_id,categories(name)&order=created_at.desc'
);

if (isset($menus['error'])) {
    $errorMessage = $menus['error'];
    $menus = [];

    $message = 'Gagal mengambil menu: ' . $errorMessage;
    $messageType = 'error';
}

// =====================================
// DATA MENU UNTUK EDIT
// =====================================

$editMenu = null;

if (!empty($_GET['edit'])) {

    $editResult = supabaseRequest(
        'GET',
        'menu_items?select=*&id=eq.' . urlencode($_GET['edit'])
    );

    if (
        is_array($editResult) &&
        !isset($editResult['error']) &&
        !empty($editResult)
    ) {
        $editMenu = $editResult[0];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Menu - Tatamu Cafe</title>

    <link rel="stylesheet" href="menu.css">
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

            <a href="menu.php" class="active">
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

        </nav>

        <a href="../index.php" class="back">
            ← Kembali ke Website
        </a>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <h1>Kelola Menu</h1>
                <p>Atur daftar menu Tatamu Cafe & Gelato.</p>
            </div>

            <a href="logout.php" class="logout-button">
                Keluar
            </a>

        </header>

        <section class="content">

            <!-- FORM MENU -->

            <div class="form-card">

                <h2 id="formTitle">
                    <?= $editMenu ? 'Edit Menu' : 'Tambah Menu Baru' ?>
                </h2>

                <form
                    method="POST"
                    action="menu.php"
                    id="menuForm"
                    enctype="multipart/form-data"
                >

                    <input
                        type="hidden"
                        name="action"
                        value="save"
                    >

                    <input
                        type="hidden"
                        name="menu_id"
                        value="<?= e($editMenu['id'] ?? '') ?>"
                    >

                    <label>Nama Menu</label>

                    <input
                        type="text"
                        name="name"
                        placeholder="Contoh: Matcha Gelato"
                        value="<?= e($editMenu['name'] ?? '') ?>"
                        required
                    >

                    <label>Kategori</label>

                    <select name="category_id" required>

                        <option value="">
                            Pilih kategori
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e($category['id']) ?>"
                                <?= isset($editMenu['category_id']) && $editMenu['category_id'] == $category['id'] ? 'selected' : '' ?>
                            >
                                <?= e($category['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Harga (Rp)</label>

                    <input
                        type="number"
                        name="price"
                        min="0"
                        placeholder="Contoh: 25000"
                        value="<?= e($editMenu['price'] ?? '') ?>"
                        required
                    >

                    <label>Deskripsi</label>

                    <textarea
                        name="description"
                        placeholder="Deskripsi menu..."
                    ><?= e($editMenu['description'] ?? '') ?></textarea>

                    <!-- UPLOAD FOTO MENU -->

                    <label>Foto Menu</label>

                    <input
                        type="hidden"
                        name="current_image_url"
                        value="<?= e($editMenu['image_url'] ?? '') ?>"
                    >

                    <input
                        type="file"
                        name="image_file"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <?php if (!empty($editMenu['image_url'])): ?>

                        <p>Foto saat ini:</p>

                        <img
                            src="<?= e($editMenu['image_url']) ?>"
                            alt="Foto menu"
                            style="width: 120px; height: 90px; object-fit: cover; border-radius: 8px;"
                        >

                    <?php endif; ?>

                    <label class="check">

                        <input
                            type="checkbox"
                            name="best_seller"
                            <?= !empty($editMenu['is_best_seller']) ? 'checked' : '' ?>
                        >

                        Tandai sebagai Best Seller

                    </label>

                    <label class="check">

                        <input
                            type="checkbox"
                            name="available"
                            <?= !isset($editMenu['is_available']) || $editMenu['is_available'] ? 'checked' : '' ?>
                        >

                        Menu tersedia

                    </label>

                    <div class="form-buttons">

                        <button type="submit" id="saveButton">
                            <?= $editMenu ? 'Simpan Perubahan' : 'Simpan Menu' ?>
                        </button>

                        <?php if ($editMenu): ?>

                            <a href="menu.php" class="cancel">
                                Batal Edit
                            </a>

                        <?php endif; ?>

                    </div>

                    <p id="formMessage" class="<?= e($messageType) ?>">
                        <?= e($message) ?>
                    </p>

                </form>

            </div>

            <!-- DAFTAR MENU -->

            <div class="table-card">

                <div class="table-heading">

                    <h2>Daftar Menu</h2>

                    <a href="menu.php" id="refreshButton">
                        Muat Ulang
                    </a>

                </div>

                <p id="listMessage">
                    <?= empty($menus) ? 'Belum ada menu. Silakan tambahkan menu baru.' : '' ?>
                </p>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>Nama Menu</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Status</th>
                                <th>Best Seller</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody id="menuTable">

                            <?php foreach ($menus as $menu): ?>

                                <tr>

                                    <td>
                                        <?= e($menu['name']) ?>
                                    </td>

                                    <td>
                                        <?= e($menu['categories']['name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format((float) $menu['price'], 0, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?= !empty($menu['is_available']) ? 'Tersedia' : 'Tidak tersedia' ?>
                                    </td>

                                    <td>
                                        <?= !empty($menu['is_best_seller']) ? 'Ya' : 'Tidak' ?>
                                    </td>

                                    <td>

                                        <a
                                            href="menu.php?edit=<?= urlencode($menu['id']) ?>"
                                            class="action-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="menu.php"
                                            style="display:inline;"
                                            onsubmit="return confirm('Yakin ingin menghapus menu ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="menu_id"
                                                value="<?= e($menu['id']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="action-delete"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</body>
</html>
