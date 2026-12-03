
<?php

require_once __DIR__ . '/supabase.php';

class SupabaseSessionHandler implements SessionHandlerInterface
{
    private string $table = 'admin_sessions';

    private function request(string $method, string $query = '', ?array $data = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL belum aktif.');
        }

        if (SUPABASE_SECRET_KEY === '') {
            throw new RuntimeException('SUPABASE_SECRET_KEY belum tersedia.');
        }

        $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . $this->table . $query;

        $headers = [
            'apikey: ' . SUPABASE_SECRET_KEY,
            'Authorization: Bearer ' . SUPABASE_SECRET_KEY,
            'Content-Type: application/json',
            'Accept: application/json',
            'Prefer: resolution=merge-duplicates, return=minimal'
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15
        ]);

        if ($data !== null) {
            $json = json_encode($data);

            if ($json === false) {
                curl_close($ch);
                throw new RuntimeException('Gagal membuat data sesi.');
            }

            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Koneksi Supabase gagal: ' . $error);
        }

        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Supabase error HTTP ' . $status . ': ' . $response);
        }

        return [
            'status' => $status,
            'body' => $response
        ];
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $query = '?session_id=eq.' . rawurlencode($id)
            . '&select=session_data,last_activity&limit=1';

        $result = $this->request('GET', $query);
        $rows = json_decode($result['body'], true);

        if (!is_array($rows) || empty($rows)) {
            return '';
        }

        $row = $rows[0];
        $lifetime = (int) ini_get('session.gc_maxlifetime');

        if ((int) $row['last_activity'] < time() - $lifetime) {
            $this->destroy($id);
            return '';
        }

        return (string) $row['session_data'];
    }

    public function write(string $id, string $data): bool
    {
        $query = '?on_conflict=session_id';

        $this->request(
            'POST',
            $query,
            [
                'session_id' => $id,
                'session_data' => $data,
                'last_activity' => time()
            ]
        );

        return true;
    }

    public function destroy(string $id): bool
    {
        $query = '?session_id=eq.' . rawurlencode($id);
        $this->request('DELETE', $query);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $cutoff = time() - $max_lifetime;

        $query = '?last_activity=lt.' . $cutoff;
        $this->request('DELETE', $query);

        return 0;
    }
}

$handler = new SupabaseSessionHandler();

ini_set('session.gc_maxlifetime', '7200');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_set_save_handler($handler, true);
