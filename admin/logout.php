<?php
require_once __DIR__ . '/../config/session.php';
session_start();

require_once __DIR__ . '/../config/supabase.php';

// Logout dari Supabase Auth
if (!empty($_SESSION['access_token'])) {
    $ch = curl_init(SUPABASE_URL . '/auth/v1/logout');

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . SUPABASE_KEY,
            'Authorization: Bearer ' . $_SESSION['access_token']
        ],
        CURLOPT_TIMEOUT => 20
    ]);

    curl_exec($ch);
    curl_close($ch);
}

// Hapus sesi PHP
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
?>