<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: " . $url);
    exit();
}

function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function auditLog(PDO $pdo, ?int $userId, string $action, string $table, ?int $recordId, array $details = []): void {
    $stmt = $pdo->prepare("
        INSERT INTO audit_log (utilisateur_id, action, table_concernee, id_enregistrement, details, ip_address, user_agent)
        VALUES (:uid, :action, :table, :rid, :details, :ip, :ua)
    ");
    $stmt->execute([
        ':uid'    => $userId,
        ':action' => $action,
        ':table'  => $table,
        ':rid'    => $recordId,
        ':details' => json_encode($details),
        ':ip'     => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua'     => $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

function getPagination(int $page, int $perPage = 20): array {
    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    return ['limit' => $perPage, 'offset' => $offset, 'page' => $page];
}
