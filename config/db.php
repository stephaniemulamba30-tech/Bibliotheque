<?php // config/db.php
declare(strict_types=1);
require_once __DIR__ . '/app.php';
$dsn = 'mysql:host=localhost;dbname=bibliotheque;charset=utf8mb4';
try {
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Connexion à la base impossible. Vérifiez MySQL et config/db.php.');
}
