<?php
// index.php - Single entry point and router for Media API
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *'); // for local testing only
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/models/MediaModel.php';

$db = new Database();
$pdo = $db->getConnection();

// Authenticate all endpoints
$userId = Auth::authenticate($pdo);

// Routing: path is provided by .htaccess as ?path=...
$path = isset($_GET['path']) ? trim($_GET['path'], '/') : '';
$segments = $path === '' ? [] : explode('/', $path);

// expecting routes like: media or media/{id}
$entity = $segments[0] ?? null;
$id = isset($segments[1]) ? intval($segments[1]) : null;

function json_input(): array {
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON body']);
        exit;
    }
    return $data ?: [];
}

function validate_media(array $data, bool $partial = false): array {
    $required = ['filename', 'original_name', 'mime_type', 'size'];
    $errors = [];

    if (!$partial) {
        foreach ($required as $f) {
            if (!array_key_exists($f, $data)) {
                $errors[] = "Missing field: $f";
            }
        }
    }

    if (isset($data['filename']) && (!is_string($data['filename']) || $data['filename'] === '')) $errors[] = "filename must be non-empty string";
    if (isset($data['original_name']) && (!is_string($data['original_name']) || $data['original_name'] === '')) $errors[] = "original_name must be non-empty string";
    if (isset($data['mime_type']) && (!is_string($data['mime_type']) || $data['mime_type'] === '')) $errors[] = "mime_type must be non-empty string";
    if (isset($data['size'])) {
        if (!is_int($data['size'])) {
            if (is_numeric($data['size'])) {
                $data['size'] = intval($data['size']);
            } else {
                $errors[] = "size must be integer";
            }
        } elseif ($data['size'] < 0) {
            $errors[] = "size must be >= 0";
        }
    }

    if ($errors) {
        http_response_code(422);
        echo json_encode(['errors' => $errors]);
        exit;
    }
    return $data;
}

$media = new MediaModel($pdo);

$method = $_SERVER['REQUEST_METHOD'];

if ($entity !== 'media') {
    http_response_code(404);
    echo json_encode(['error' => 'Not Found']);
    exit;
}

switch ($method) {
    case 'GET':
        if ($id === null) {
            // list
            $rows = $media->getAll();
            echo json_encode($rows);
        } else {
            $row = $media->getById($id);
            if (!$row) {
                http_response_code(404);
                echo json_encode(['error' => 'Media not found']);
                exit;
            }
            echo json_encode($row);
        }
        break;

    case 'POST':
        if ($id !== null) {
            http_response_code(400);
            echo json_encode(['error' => 'POST should target /api/media']);
            exit;
        }
        $data = json_input();
        $data = validate_media($data);
        $newId = $media->create($data);
        http_response_code(201);
        header('Location: /api/media/' . $newId);
        echo json_encode(['id' => $newId] + $media->getById($newId));
        break;

    case 'PUT':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'PUT requires /api/media/{id}']);
            exit;
        }
        if (!$media->getById($id)) {
            http_response_code(404);
            echo json_encode(['error' => 'Media not found']);
            exit;
        }
        $data = json_input();
        $data = validate_media($data, false); // require all for simplicity
        $ok = $media->update($id, $data);
        echo json_encode($media->getById($id));
        break;

    case 'DELETE':
        if ($id === null) {
            http_response_code(400);
            echo json_encode(['error' => 'DELETE requires /api/media/{id}']);
            exit;
        }
        if (!$media->getById($id)) {
            http_response_code(404);
            echo json_encode(['error' => 'Media not found']);
            exit;
        }
        $media->delete($id);
        http_response_code(204);
        break;

    default:
        header('Allow: GET, POST, PUT, DELETE, OPTIONS');
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        break;
}
