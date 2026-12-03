<?php
require_once __DIR__ . '/../config/session.php';
session_start();

if (empty($_SESSION['admin_id']) || empty($_SESSION['access_token'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/supabase.php';

// =====================================
// FUNGSI REQUEST SUPABASE
// =====================================

function blogSupabaseRequest($method, $endpoint, $data = null) {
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
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        return ['error' => $error];
    }

    $result = json_decode($response, true);

    if ($status >= 400) {
        return [
            'error' => $result['message']
                ?? $result['msg']
                ?? 'Permintaan gagal.'
        ];
    }

    return $result ?? [];
}

// =====================================
// FUNGSI UPLOAD FOTO BLOG
// =====================================

function uploadBlogImage($file) {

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

    $fileName = 'blog-' . time() . '-' .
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
// ESCAPE HTML
// =====================================

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// =====================================
// MEMBUAT SLUG
// =====================================

function createBlogSlug($title) {
    $title = strtolower(trim($title));

    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);

        if ($converted !== false) {
            $title = $converted;
        }
    }

    $title = preg_replace('/[^a-z0-9]+/', '-', $title);

    return trim($title, '-');
}

// =====================================
// PESAN
// =====================================

$message = '';
$messageType = '';

// =====================================
// PROSES FORM
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // =================================
    // SIMPAN ATAU EDIT ARTIKEL
    // =================================

    if ($action === 'save') {

        $blogId = $_POST['blog_id'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = trim($_POST['content'] ?? '');

        // Pertahankan foto lama saat edit.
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

                $uploadResult = uploadBlogImage($_FILES['image_file']);

                if (isset($uploadResult['error'])) {

                    $message = 'Gagal upload foto: ' . $uploadResult['error'];
                    $messageType = 'error';

                } else {

                    $imageUrl = $uploadResult['url'];
                }
            }
        }

        // VALIDASI DAN SIMPAN
        if ($messageType === 'error') {

            // Hentikan proses jika upload gagal.

        } elseif (
            $title === '' ||
            $excerpt === '' ||
            $content === ''
        ) {

            $message = 'Judul, ringkasan, dan isi artikel wajib diisi.';
            $messageType = 'error';

        } else {

            $blogData = [
                'title' => $title,
                'slug' => createBlogSlug($title),
                'excerpt' => $excerpt,
                'content' => $content,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
                'is_published' => isset($_POST['published']),
                'updated_at' => date('c')
            ];

            if ($blogId !== '') {

                // EDIT ARTIKEL
                $result = blogSupabaseRequest(
                    'PATCH',
                    'blogs?id=eq.' . urlencode($blogId),
                    $blogData
                );

                $successMessage = 'Artikel berhasil diperbarui!';

            } else {

                // TAMBAH ARTIKEL
                $result = blogSupabaseRequest(
                    'POST',
                    'blogs',
                    $blogData
                );

                $successMessage = 'Artikel berhasil ditambahkan!';
            }

            if (isset($result['error'])) {

                $message = 'Gagal menyimpan artikel: ' . $result['error'];
                $messageType = 'error';

            } else {

                $message = $successMessage;
                $messageType = 'success';
            }
        }
    }

    // =================================
    // HAPUS ARTIKEL
    // =================================

    if ($action === 'delete') {

        $blogId = $_POST['blog_id'] ?? '';

        if ($blogId !== '') {

            $result = blogSupabaseRequest(
                'DELETE',
                'blogs?id=eq.' . urlencode($blogId)
            );

            if (isset($result['error'])) {

                $message = 'Gagal menghapus artikel: ' . $result['error'];
                $messageType = 'error';

            } else {

                $message = 'Artikel berhasil dihapus!';
                $messageType = 'success';
            }
        }
    }
}

// =====================================
// AMBIL DAFTAR ARTIKEL
// =====================================

$blogs = blogSupabaseRequest(
    'GET',
    'blogs?select=*&order=created_at.desc'
);

if (isset($blogs['error'])) {
    $listError = $blogs['error'];
    $blogs = [];
} else {
    $listError = '';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Blog - Tatamu Cafe</title>

    <link rel="stylesheet" href="blog.css">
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

            <a href="blog.php" class="active">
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
                <h1>Kelola Blog</h1>
                <p>Atur artikel dan informasi Tatamu Cafe & Gelato.</p>
            </div>

            <a href="logout.php" class="logout-button">
                Keluar
            </a>

        </header>

        <!-- FORM ARTIKEL -->

        <section class="form-card">

            <h2 id="formTitle">Tambah Artikel Baru</h2>

            <?php if ($message !== ''): ?>

                <p style="color: <?= $messageType === 'success' ? '#27834a' : '#c0392b' ?>;">
                    <?= e($message) ?>
                </p>

            <?php endif; ?>

            <form
                method="POST"
                action="blog.php"
                enctype="multipart/form-data"
            >

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="blog_id"
                    id="blogId"
                >

                <label>Judul Artikel</label>

                <input
                    type="text"
                    name="title"
                    id="title"
                    placeholder="Masukkan judul artikel"
                    required
                >

                <label>Ringkasan Artikel</label>

                <textarea
                    name="excerpt"
                    id="excerpt"
                    placeholder="Tuliskan ringkasan singkat artikel"
                    required
                ></textarea>

                <label>Isi Artikel</label>

                <textarea
                    name="content"
                    id="content"
                    class="content-input"
                    placeholder="Tuliskan isi lengkap artikel..."
                    required
                ></textarea>

                <!-- UPLOAD FOTO ARTIKEL -->

                <label>Foto Artikel</label>

                <input
                    type="hidden"
                    name="current_image_url"
                    id="currentImageUrl"
                >

                <input
                    type="file"
                    name="image_file"
                    id="imageFile"
                    accept="image/jpeg,image/png,image/webp"
                >

                <div id="currentImagePreview" hidden>

                    <p>Foto saat ini:</p>

                    <img
                        id="previewImage"
                        src=""
                        alt="Foto artikel"
                        style="width: 150px; height: 110px; object-fit: cover; border-radius: 8px;"
                    >

                </div>

                <label class="check">

                    <input
                        type="checkbox"
                        name="published"
                        id="published"
                    >

                    Terbitkan artikel sekarang

                </label>

                <div class="form-buttons">

                    <button type="submit" id="saveButton">
                        Simpan Artikel
                    </button>

                    <button
                        type="button"
                        id="cancelButton"
                        hidden
                        onclick="resetForm()"
                    >
                        Batal Edit
                    </button>

                </div>

            </form>

        </section>

        <!-- DAFTAR ARTIKEL -->

        <section class="table-card">

            <div class="table-heading">

                <h2>Daftar Artikel</h2>

                <button
                    type="button"
                    onclick="window.location.reload()"
                >
                    Muat Ulang
                </button>

            </div>

            <?php if ($listError !== ''): ?>

                <p>Gagal memuat artikel: <?= e($listError) ?></p>

            <?php elseif (empty($blogs)): ?>

                <p>Belum ada artikel. Silakan tambahkan artikel baru.</p>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Judul Artikel</th>
                                <th>Status</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($blogs as $blog): ?>

                                <tr>

                                    <td><?= e($blog['title']) ?></td>

                                    <td>
                                        <?= !empty($blog['is_published']) ? 'Terbit' : 'Draft' ?>
                                    </td>

                                    <td>
                                        <?= !empty($blog['created_at'])
                                            ? e(date('d F Y', strtotime($blog['created_at'])))
                                            : '-' ?>
                                    </td>

                                    <td>

                                        <button
                                            type="button"
                                            class="action-edit"
                                            onclick='editBlog(<?= e(json_encode($blog, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)'
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="blog.php"
                                            style="display:inline;"
                                            onsubmit="return confirm('Yakin ingin menghapus artikel ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="blog_id"
                                                value="<?= e($blog['id']) ?>"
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

            <?php endif; ?>

        </section>

    </main>

    <script>

        function editBlog(blog) {

            document.getElementById('blogId').value = blog.id;
            document.getElementById('title').value = blog.title || '';
            document.getElementById('excerpt').value = blog.excerpt || '';
            document.getElementById('content').value = blog.content || '';

            document.getElementById('currentImageUrl').value = blog.image_url || '';

            const preview = document.getElementById('currentImagePreview');
            const previewImage = document.getElementById('previewImage');

            if (blog.image_url) {
                previewImage.src = blog.image_url;
                preview.hidden = false;
            } else {
                previewImage.src = '';
                preview.hidden = true;
            }

            document.getElementById('imageFile').value = '';

            document.getElementById('published').checked = blog.is_published;

            document.getElementById('formTitle').textContent = 'Edit Artikel';
            document.getElementById('saveButton').textContent = 'Simpan Perubahan';
            document.getElementById('cancelButton').hidden = false;

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function resetForm() {

            document.querySelector('form[action="blog.php"]').reset();

            document.getElementById('blogId').value = '';
            document.getElementById('currentImageUrl').value = '';

            document.getElementById('previewImage').src = '';
            document.getElementById('currentImagePreview').hidden = true;

            document.getElementById('formTitle').textContent = 'Tambah Artikel Baru';
            document.getElementById('saveButton').textContent = 'Simpan Artikel';
            document.getElementById('cancelButton').hidden = true;
        }

    </script>

</body>
</html>
