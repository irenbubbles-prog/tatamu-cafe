<?php
session_start();

if (empty($_SESSION['admin_id']) || empty($_SESSION['access_token'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/supabase.php';

// FUNGSI REQUEST KE SUPABASE DATABASE
function galleryRequest($method, $endpoint, $data = null) {
    $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . $endpoint;

    $headers = [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . $_SESSION['access_token'],
        'Content-Type: application/json',
        'Accept: application/json'
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30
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
            'error' => $result['message'] ?? $result['error'] ?? $response
        ];
    }

    return $result ?? [];
}

// FUNGSI UPLOAD FOTO KE SUPABASE STORAGE
function uploadGalleryImage($file) {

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
    $fileName = time() . '-' . bin2hex(random_bytes(8)) . '.' . $extension;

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

// ESCAPE HTML
function galleryE($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$messageType = '';

// PROSES FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // TAMBAH ATAU EDIT FOTO
    if ($action === 'save') {

        $id = trim($_POST['gallery_id'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $imageUrl = trim($_POST['current_image_url'] ?? '');

        if ($title === '') {

            $message = 'Judul foto wajib diisi.';
            $messageType = 'error';

        } else {

            $fileSelected = isset($_FILES['image_file']) &&
                $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE;

            if (!$id && !$fileSelected) {

                $message = 'Silakan pilih foto terlebih dahulu.';
                $messageType = 'error';

            } elseif (
                $fileSelected &&
                $_FILES['image_file']['error'] !== UPLOAD_ERR_OK
            ) {

                $message = 'Gagal menerima file foto.';
                $messageType = 'error';

            } else {

                $uploadError = '';

                // UPLOAD FOTO BARU JIKA DIPILIH
                if ($fileSelected) {

                    $uploadResult = uploadGalleryImage($_FILES['image_file']);

                    if (isset($uploadResult['error'])) {
                        $uploadError = $uploadResult['error'];
                    } else {
                        $imageUrl = $uploadResult['url'];
                    }
                }

                if ($uploadError !== '') {

                    $message = $uploadError;
                    $messageType = 'error';

                } elseif ($imageUrl === '') {

                    $message = 'Foto belum tersedia.';
                    $messageType = 'error';

                } else {

                    $galleryData = [
                        'title' => $title,
                        'image_url' => $imageUrl,
                        'description' => $description !== '' ? $description : null
                    ];

                    if ($id !== '') {

                        $result = galleryRequest(
                            'PATCH',
                            'gallery?id=eq.' . urlencode($id),
                            $galleryData
                        );

                        $successMessage = 'Foto galeri berhasil diperbarui!';

                    } else {

                        $result = galleryRequest(
                            'POST',
                            'gallery',
                            $galleryData
                        );

                        $successMessage = 'Foto galeri berhasil ditambahkan!';
                    }

                    if (isset($result['error'])) {
                        $message = 'Gagal menyimpan foto: ' . $result['error'];
                        $messageType = 'error';
                    } else {
                        $message = $successMessage;
                        $messageType = 'success';
                    }
                }
            }
        }
    }

    // HAPUS FOTO DARI DATABASE
    if ($action === 'delete') {

        $id = trim($_POST['gallery_id'] ?? '');

        if ($id !== '') {

            $result = galleryRequest(
                'DELETE',
                'gallery?id=eq.' . urlencode($id)
            );

            if (isset($result['error'])) {
                $message = 'Gagal menghapus foto: ' . $result['error'];
                $messageType = 'error';
            } else {
                $message = 'Foto berhasil dihapus dari daftar galeri!';
                $messageType = 'success';
            }
        }
    }
}

// AMBIL DATA GALERI
$gallery = galleryRequest(
    'GET',
    'gallery?select=*&order=created_at.desc'
);

if (isset($gallery['error'])) {
    $listError = $gallery['error'];
    $gallery = [];
} else {
    $listError = '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri - Tatamu Cafe</title>
    <link rel="stylesheet" href="gallery.css">
    <link rel="stylesheet" href="sidebar.css">
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <img class="brand-logo" src="../assets/tatamu-logo-horizontal-kuning.png" alt="Tatamu Cafe, Gelato, Workspace">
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
            <a href="gallery.php" class="active">
                <span class="nav-icon">▧</span>
                <span>Galeri</span>
            </a>
            <a href="testimoni.php">
                <span class="nav-icon">☆</span>
                <span>Testimoni</span>
            </a>
            <a href="settings.php">
                <span class="nav-icon">⚙</span>
                <span>Pengaturan Cafe</span>
            </a>
        </nav>

        <a href="../index.php" class="back">← Kembali ke Website</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Kelola Galeri</h1>
                <p>Tambah dan kelola foto dokumentasi Tatamu Cafe.</p>
            </div>
            <a href="logout.php" class="logout-button">Keluar</a>
        </header>

        <section class="form-card">
            <h2 id="formTitle">Tambah Foto Galeri</h2>

            <?php if ($message !== ''): ?>
                <p style="color: <?= $messageType === 'success' ? '#27834a' : '#c0392b' ?>;">
                    <?= galleryE($message) ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="gallery.php" enctype="multipart/form-data">

                <input type="hidden" name="action" value="save">
                <input type="hidden" name="gallery_id" id="galleryId">
                <input type="hidden" name="current_image_url" id="currentImageUrl">

                <label for="title">Judul Foto</label>
                <input type="text" name="title" id="title"
                    placeholder="Contoh: Suasana Cafe" required>

                <label for="imageFile">Pilih Foto</label>
                <input
                    type="file"
                    name="image_file"
                    id="imageFile"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small>Format gambar: JPG, PNG, atau WebP. Maksimal 5 MB.</small>

                <div id="imagePreviewContainer" hidden>
                    <p>Preview Foto:</p>
                    <img
                        id="imagePreview"
                        src=""
                        alt="Preview foto galeri"
                        style="width: 200px; max-width: 100%; height: 150px; object-fit: cover; border-radius: 10px;"
                    >
                </div>

                <label for="description">Deskripsi</label>
                <textarea name="description" id="description"
                    placeholder="Deskripsi foto..."></textarea>

                <div class="form-buttons">
                    <button type="submit" id="saveButton">Simpan Foto</button>
                    <button type="button" id="cancelButton" class="cancel-button"
                        onclick="resetForm()" hidden>Batal Edit</button>
                </div>

            </form>
        </section>

        <section class="list-card">
            <div class="list-header">
                <h2>Daftar Galeri</h2>
                <button type="button" onclick="window.location.reload()">
                    Muat Ulang
                </button>
            </div>

            <?php if ($listError !== ''): ?>

                <p>Gagal mengambil galeri: <?= galleryE($listError) ?></p>

            <?php elseif (empty($gallery)): ?>

                <p>Belum ada foto galeri.</p>

            <?php else: ?>

                <div class="gallery-grid">

                    <?php foreach ($gallery as $item): ?>

                        <div class="gallery-item">

                            <img
                                src="<?= galleryE($item['image_url']) ?>"
                                alt="<?= galleryE($item['title'] ?? 'Foto galeri') ?>"
                                loading="lazy"
                            >

                            <div class="gallery-info">

                                <h3><?= galleryE($item['title'] ?? 'Tanpa judul') ?></h3>

                                <p>
                                    <?= galleryE($item['description'] ?? 'Tidak ada deskripsi.') ?>
                                </p>

                                <div class="gallery-actions">

                                    <button
                                        type="button"
                                        class="edit-button"
                                        onclick='editGallery(<?= galleryE(json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>)'>
                                        Edit
                                    </button>

                                    <form method="POST" action="gallery.php"
                                        style="display:inline;"
                                        onsubmit="return confirm('Yakin ingin menghapus foto ini?')">

                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="gallery_id"
                                            value="<?= galleryE($item['id']) ?>">

                                        <button type="submit" class="delete-button">
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <script>
        const imageFileInput = document.getElementById('imageFile');
        const imagePreview = document.getElementById('imagePreview');
        const imagePreviewContainer = document.getElementById('imagePreviewContainer');

        let previewUrl = null;

        // PREVIEW FOTO
        imageFileInput.addEventListener('change', function () {
            const file = this.files[0];

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            if (!file) {
                const oldUrl = document.getElementById('currentImageUrl').value;

                if (oldUrl) {
                    imagePreview.src = oldUrl;
                    imagePreviewContainer.hidden = false;
                } else {
                    imagePreviewContainer.hidden = true;
                }

                return;
            }

            if (!file.type.startsWith('image/') || file.size > 5 * 1024 * 1024) {
                alert('Pilih gambar JPG, PNG, atau WebP dengan ukuran maksimal 5 MB.');
                this.value = '';
                return;
            }

            previewUrl = URL.createObjectURL(file);
            imagePreview.src = previewUrl;
            imagePreviewContainer.hidden = false;
        });

        // EDIT FOTO
        function editGallery(item) {
            document.getElementById('galleryId').value = item.id;
            document.getElementById('currentImageUrl').value = item.image_url || '';

            document.getElementById('title').value = item.title || '';
            document.getElementById('description').value = item.description || '';
            imageFileInput.value = '';

            if (item.image_url) {
                imagePreview.src = item.image_url;
                imagePreviewContainer.hidden = false;
            }

            document.getElementById('formTitle').textContent = 'Edit Foto Galeri';
            document.getElementById('saveButton').textContent = 'Simpan Perubahan';
            document.getElementById('cancelButton').hidden = false;

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // RESET FORM
        function resetForm() {
            document.querySelector('.form-card form').reset();

            document.getElementById('galleryId').value = '';
            document.getElementById('currentImageUrl').value = '';

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            imagePreview.src = '';
            imagePreviewContainer.hidden = true;

            document.getElementById('formTitle').textContent = 'Tambah Foto Galeri';
            document.getElementById('saveButton').textContent = 'Simpan Foto';
            document.getElementById('cancelButton').hidden = true;
        }
    </script>

</body>
</html>
