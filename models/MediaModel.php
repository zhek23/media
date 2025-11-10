<?php
// models/MediaModel.php
class MediaModel {
    private PDO $pdo;
    private string $table = "media";

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT id, filename, original_name, mime_type, size, created_at, updated_at FROM {$this->table} ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT id, filename, original_name, mime_type, size, created_at, updated_at FROM {$this->table} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int {
        $sql = "INSERT INTO {$this->table} (filename, original_name, mime_type, size) VALUES (:filename, :original_name, :mime_type, :size)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':filename' => $data['filename'],
            ':original_name' => $data['original_name'],
            ':mime_type' => $data['mime_type'],
            ':size' => $data['size'],
        ]);
        return intval($this->pdo->lastInsertId());
    }

    public function update(int $id, array $data): bool {
        $sql = "UPDATE {$this->table} SET filename = :filename, original_name = :original_name, mime_type = :mime_type, size = :size WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':filename' => $data['filename'],
            ':original_name' => $data['original_name'],
            ':mime_type' => $data['mime_type'],
            ':size' => $data['size'],
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
