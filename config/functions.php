
<?php

require_once __DIR__ . '/supabase.php';

function getSupabaseData($table, $query = '') {
    $url = SUPABASE_URL . '/rest/v1/' . $table;

    if ($query !== '') {
        $url .= '?' . $query;
    }

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . SUPABASE_KEY,
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['error' => $error];
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if ($status >= 400) {
        return ['error' => $data];
    }

    return $data;
}

?>
