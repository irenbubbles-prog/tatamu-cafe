
<?php
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/supabase.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#testimonials');
    exit;
}

$name = trim($_POST['customer_name'] ?? '');
$message = trim($_POST['message'] ?? '');
$rating = (int) ($_POST['rating'] ?? 0);

if ($name === '' || $message === '' || $rating < 1 || $rating > 5) {
    header('Location: index.php?review=invalid#testimonials');
    exit;
}

$data = [
    'customer_nam' => $name,
    'message' => $message,
    'rating' => $rating,
    'is_visible' => false
];

$ch = curl_init(SUPABASE_URL . '/rest/v1/testimonials');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Content-Type: application/json',
        'Prefer: return=minimal'
    ]
]);

$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($status >= 200 && $status < 300) {
    header('Location: index.php?review=success#testimonials');
} else {
    header('Location: index.php?review=error#testimonials');
}

exit;
