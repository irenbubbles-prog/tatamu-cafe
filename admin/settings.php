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

function settingsRequest($method, $endpoint, $data = null) {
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

function settingsErrorMessage($result) {
    $error = $result['error'] ?? 'Kesalahan tidak diketahui.';

    if (is_array($error)) {
        return $error['message'] ?? json_encode($error);
    }

    return $error;
}

// =====================================
// AMBIL PENGATURAN CAFE
// =====================================

$loadResult = settingsRequest(
    'GET',
    'cafe_settings?select=*&limit=1'
);

$currentSettings = null;
$formMessage = '';
$formMessageType = 'success';

if (isset($loadResult['error'])) {
    $formMessage = 'Gagal mengambil pengaturan: ' .
        settingsErrorMessage($loadResult);
    $formMessageType = 'error';
} else {
    $currentSettings = $loadResult['data'][0] ?? null;

    if (!$currentSettings) {
        $formMessage = 'Belum ada pengaturan. Silakan isi informasi cafe.';
    } else {
        $formMessage = 'Pengaturan berhasil dimuat.';
    }
}

// =====================================
// PROSES SIMPAN PENGATURAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $cafeName = trim($_POST['cafe_name'] ?? '');

    $settingsData = [
        'cafe_name' => $cafeName,
        'address' => trim($_POST['address'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'instagram' => trim($_POST['instagram'] ?? ''),
        'opening_hours' => trim($_POST['opening_hours'] ?? ''),
        'maps_url' => trim($_POST['maps_url'] ?? ''),
        'updated_at' => date('c')
    ];

    if ($cafeName === '') {

        $formMessage = 'Nama cafe wajib diisi.';
        $formMessageType = 'error';

    } else {

        // Jika data sudah ada, lakukan UPDATE.
        if ($currentSettings) {

            $oldCafeName = $currentSettings['cafe_name'];

            $result = settingsRequest(
                'PATCH',
                'cafe_settings?cafe_name=eq.' . rawurlencode($oldCafeName),
                $settingsData
            );

        } else {

            // Jika belum ada, lakukan INSERT.
            $result = settingsRequest(
                'POST',
                'cafe_settings',
                $settingsData
            );
        }

        if (isset($result['error'])) {

            $formMessage = 'Gagal menyimpan pengaturan: ' .
                settingsErrorMessage($result);

            $formMessageType = 'error';

        } else {

            $formMessage = 'Pengaturan cafe berhasil disimpan!';

            // Ambil ulang data terbaru.
            $loadResult = settingsRequest(
                'GET',
                'cafe_settings?select=*&limit=1'
            );

            if (!isset($loadResult['error'])) {
                $currentSettings = $loadResult['data'][0] ?? null;
            }
        }
    }
}

// =====================================
// NILAI FORM
// =====================================

$cafeNameValue = $currentSettings['cafe_name'] ?? '';
$addressValue = $currentSettings['address'] ?? '';
$phoneValue = $currentSettings['phone'] ?? '';
$instagramValue = $currentSettings['instagram'] ?? '';
$openingHoursValue = $currentSettings['opening_hours'] ?? '';
$mapsUrlValue = $currentSettings['maps_url'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengaturan Cafe - Tatamu Cafe</title>

    <link rel="stylesheet" href="settings.css">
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

            <a href="testimoni.php">
                <span class="nav-icon">☆</span>
                <span>Testimoni</span>
            </a>

            <a href="settings.php" class="active">
                <span class="nav-icon">⚙</span>
                <span>Pengaturan Cafe</span>
            </a>

        </nav>

        <a href="../index.php" class="back">
            ← Kembali ke Website
        </a>

    </aside>


    <main class="main-content">

        <header>

            <div>
                <h1>Pengaturan Cafe</h1>
                <p>Atur informasi dan kontak Tatamu Cafe & Gelato.</p>
            </div>

            <a
                href="logout.php"
                id="logoutButton"
                style="text-decoration:none;"
             class="logout-button">
                Keluar
            </a>

        </header>


        <section class="form-card">

            <h2>Informasi Cafe</h2>

            <form method="POST" action="settings.php">

                <label for="cafeName">Nama Cafe</label>

                <input
                    type="text"
                    id="cafeName"
                    name="cafe_name"
                    placeholder="Nama cafe"
                    value="<?= e($cafeNameValue) ?>"
                    required
                >


                <label for="address">Alamat Cafe</label>

                <textarea
                    id="address"
                    name="address"
                    placeholder="Masukkan alamat cafe"
                ><?= e($addressValue) ?></textarea>


                <label for="phone">Nomor Telepon / WhatsApp</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    placeholder="08xxxxxxxxxx"
                    value="<?= e($phoneValue) ?>"
                >


                <label for="instagram">Instagram</label>

                <input
                    type="text"
                    id="instagram"
                    name="instagram"
                    placeholder="@instagram"
                    value="<?= e($instagramValue) ?>"
                >


                <label for="openingHours">Jam Operasional</label>

                <textarea
                    id="openingHours"
                    name="opening_hours"
                    placeholder="Contoh: Senin - Minggu, 10.00 - 22.00"
                ><?= e($openingHoursValue) ?></textarea>


                <label for="mapsUrl">Link Google Maps</label>

                <input
                    type="url"
                    id="mapsUrl"
                    name="maps_url"
                    placeholder="https://maps.google.com/..."
                    value="<?= e($mapsUrlValue) ?>"
                >


                <button type="submit" id="saveButton">
                    Simpan Pengaturan
                </button>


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

    </main>

</body>
</html>
