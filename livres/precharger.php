<?php // livres/precharger.php
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/reading.php';
header('Content-Type: application/json; charset=utf-8');

function preload_reply(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
}
function preload_counts(PDO $pdo): array {
    $ids = $pdo->query("SELECT DISTINCT gutenberg_id FROM livres WHERE source='gutenberg' AND gutenberg_id>0")->fetchAll(PDO::FETCH_COLUMN);
    $ready = 0;
    foreach ($ids as $id) if (gutenberg_cache_ready((int)$id)) $ready++;
    return ['total' => count($ids), 'ready' => $ready];
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST'); preload_reply(405, ['ok' => false, 'message' => 'Méthode non autorisée.']); exit;
}
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
    preload_reply(419, ['ok' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page.']); exit;
}
$userId = current_user_id();
$userCheck = $pdo->prepare('SELECT id FROM utilisateurs WHERE id=?');
$userCheck->execute([$userId]);
if (!$userCheck->fetchColumn()) { preload_reply(401, ['ok' => false, 'message' => 'Connectez-vous pour précharger les livres.']); exit; }
$bookId = null;
if (array_key_exists('book_id', $_POST)) {
    $bookValue = filter_var($_POST['book_id'], FILTER_VALIDATE_INT);
    if ($bookValue === false || $bookValue < 1) { preload_reply(400, ['ok' => false, 'message' => 'Identifiant de livre invalide.']); exit; }
    $bookId = (int)$bookValue;
}
$afterId = filter_var($_POST['after_id'] ?? 0, FILTER_VALIDATE_INT);
if ($afterId === false || $afterId < 0) {
    preload_reply(400, ['ok' => false, 'message' => 'Position de préchargement invalide.']); exit;
}

try {
    @set_time_limit(150);
    $counts = preload_counts($pdo);
    if ($bookId !== null) {
        $statement = $pdo->prepare("SELECT id,gutenberg_id,titre,auteur,langue FROM livres WHERE id=? AND source='gutenberg' AND gutenberg_id>0");
        $statement->execute([$bookId]);
        $book = $statement->fetch();
        if (!$book) { preload_reply(404, ['ok' => false, 'message' => 'Livre à précharger introuvable.']); exit; }
        if (gutenberg_cache_ready((int)$book['gutenberg_id'])) {
            preload_reply(200, ['ok' => true, 'cached' => true, 'ready' => $counts['ready'], 'total' => $counts['total']]); exit;
        }
    } else {
        $rows = $pdo->prepare("SELECT id,gutenberg_id,titre,auteur,langue FROM livres WHERE source='gutenberg' AND gutenberg_id>0 AND id>? ORDER BY id");
        $rows->execute([(int)$afterId]);
        $book = null;
        foreach ($rows->fetchAll() as $candidate) {
            if (!gutenberg_cache_ready((int)$candidate['gutenberg_id'])) { $book = $candidate; break; }
        }
        if (!$book) {
            preload_reply(200, ['ok' => true, 'done' => true, 'ready' => $counts['ready'], 'total' => $counts['total']]); exit;
        }
    }

    try {
        $loaded = load_gutenberg_text((int)$book['gutenberg_id'], (string)$book['titre'], (string)$book['auteur'], (string)($book['langue'] ?? ''));
        $counts = preload_counts($pdo);
        preload_reply(200, [
            'ok' => true, 'done' => false, 'cached' => (bool)$loaded['cached'], 'downloaded' => (bool)$loaded['cached'],
            'next_id' => (int)$book['id'], 'ready' => $counts['ready'], 'total' => $counts['total'],
            'title' => $book['titre'], 'source' => $loaded['source'],
        ]);
    } catch (RuntimeException $exception) {
        error_log('Préchargement multi-source ' . $book['gutenberg_id'] . ' : ' . $exception->getMessage());
        $counts = preload_counts($pdo);
        preload_reply(200, [
            'ok' => true, 'done' => false, 'failed' => true, 'cached' => false,
            'next_id' => (int)$book['id'], 'ready' => $counts['ready'], 'total' => $counts['total'],
            'title' => $book['titre'],
        ]);
    }
} catch (PDOException $exception) {
    error_log($exception->__toString());
    preload_reply(500, ['ok' => false, 'message' => 'Erreur de base de données pendant le préchargement.']);
}
