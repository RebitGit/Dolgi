<?php
// offer_delete.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

$userId = (int)$_SESSION['user_id'];
$offerId = (int)($_POST['id'] ?? 0);

$csrf = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Неверный CSRF-токен');
}

$stmt = $pdo->prepare('SELECT user_id FROM offers WHERE id = ?');
$stmt->execute([$offerId]);
$row = $stmt->fetch();

if (!$row || (int)$row['user_id'] !== $userId) {
    http_response_code(403);
    exit('Доступ запрещён');
}

$stmt = $pdo->prepare('DELETE FROM offers WHERE id = ? AND user_id = ?');
$stmt->execute([$offerId, $userId]);

header('Location: dashboard.php?page=my_offers');
exit;
?>