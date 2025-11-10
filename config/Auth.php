<?php
// config/Auth.php
require_once __DIR__ . '/Database.php';

class Auth {
    public static function getHeader(string $name): ?string {
        // Header names are case-insensitive; Apache provides getallheaders()
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        if (!empty($headers)) {
            foreach ($headers as $k => $v) {
                if (strcasecmp($k, $name) === 0) {
                    return trim($v);
                }
            }
        }
        // Fallback for environments without getallheaders()
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? trim($_SERVER[$key]) : null;
    }

    public static function authenticate(PDO $pdo): ?int {
        $apiKey = self::getHeader('X-API-Key');
        if (!$apiKey) {
            self::unauthorized("Missing X-API-Key header.");
        }
        // Fetch active keys and verify (we store only hashes)
        $stmt = $pdo->prepare("SELECT id, api_key_hash, user_id FROM api_keys WHERE is_active = 1");
        $stmt->execute();
        $keys = $stmt->fetchAll();
        foreach ($keys as $row) {
            if (password_verify($apiKey, $row['api_key_hash'])) {
                return $row['user_id'] ? intval($row['user_id']) : 0;
            }
        }
        self::unauthorized("Invalid or inactive API key.");
        return null; // unreachable
    }

    private static function unauthorized(string $message): void {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => $message]);
        exit;
    }
}
