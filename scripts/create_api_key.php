<?php
// scripts/create_api_key.php
// DEV-ONLY helper to generate and insert an API key. DELETE this file in production.
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/Database.php';

$user = isset($_GET['user']) ? trim($_GET['user']) : null;
if ($user === null || $user === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Pass ?user=USERNAME to generate a key']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->getConnection();

    // Generate a random key (human-friendly hex)
    $key = bin2hex(random_bytes(24)); // 48 hex chars
    $hash = password_hash($key, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO api_keys (api_key_hash, user_id, is_active) VALUES (:hash, :user_id, 1)");
    $stmt->execute([
        ':hash' => $hash,
        ':user_id' => null
    ]);

    echo json_encode([
        'api_key' => $key,
        'note' => 'Store this key securely. You will not see it again.',
        'next_steps' => [
            'Use this in header: X-API-Key: ' . $key,
            'You can now call /api/media endpoints.'
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
