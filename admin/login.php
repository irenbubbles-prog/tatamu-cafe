<?php
require_once __DIR__ . '/../config/session.php';
session_start();

require_once __DIR__ . '/../config/supabase.php';

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // LOGIN KE SUPABASE AUTH
    $ch = curl_init(SUPABASE_URL . '/auth/v1/token?grant_type=password');

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . SUPABASE_KEY,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'email' => $email,
            'password' => $password
        ]),
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $authData = json_decode($response, true);

    if ($status !== 200 || empty($authData['user']['id'])) {

        $errorMessage = $authData['msg']
            ?? $authData['message']
            ?? 'Email atau password salah.';

    } else {

        $userId = $authData['user']['id'];
        $accessToken = $authData['access_token'];

        // PERIKSA AKUN DI TABEL ADMIN_USERS
        $url = SUPABASE_URL . '/rest/v1/admin_users?select=user_id&user_id=eq.' . urlencode($userId);

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . SUPABASE_KEY,
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 20
        ]);

        $adminResponse = curl_exec($ch);
        $adminStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $adminData = json_decode($adminResponse, true);

        if ($adminStatus >= 400) {

            $errorMessage = 'Gagal memeriksa akses admin.';

        } elseif (empty($adminData)) {

            $errorMessage = 'Akun ini tidak memiliki akses admin.';

        } else {

    // PERBARUI ID SESSION SETELAH LOGIN BERHASIL
    session_regenerate_id(true);

    $_SESSION['admin_id'] = $userId;
    $_SESSION['access_token'] = $accessToken;

    header('Location: dashboard.php');
    exit;
}
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Tatamu Cafe</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>

    <main class="login-container">
        <div class="login-card">

            <div class="login-logo">
                <img src="../assets/tatamu-logo-horizontal-kuning.png"
                     alt="Tatamu Cafe, Gelato, Workspace">
            </div>

            <h1>Welcome Back!</h1>

            <p class="description">
                Silakan login untuk mengelola website Tatamu Cafe.
            </p>

            <form method="POST" action="login.php">

                <label for="email">Email</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    placeholder="Masukkan email admin"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Masukkan password"
                    required
                >

                <button type="submit" id="loginButton">
                    Login
                </button>

                <p id="message" style="color:#c0392b;">
                    <?= htmlspecialchars($errorMessage) ?>
                </p>

            </form>

            <a href="../index.php" class="back-link">
                ← Kembali ke Website
            </a>

        </div>
    </main>

</body>
</html>
