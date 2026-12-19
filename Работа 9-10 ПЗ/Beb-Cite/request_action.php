<?php
// request_action.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

$userId = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_POST['csrf_token'] ?? '';
if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
    http_response_code(403);
    exit('Неверный CSRF-токен');
}

$action = $_POST['action'] ?? '';

$allowedStatuses = ['pending', 'in_progress', 'accepted', 'rejected', 'cancelled'];
$finalStatuses   = ['accepted', 'rejected', 'cancelled'];

if ($action === 'send') {
    $offerId = (int) ($_POST['offer_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');

    if ($message === '' || mb_strlen($message) > 1000) {
        header('Location: dashboard.php?page=offer&id=' . $offerId . '&err=message');
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, user_id, status FROM offers WHERE id = ?');
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();

    if (!$offer || $offer['status'] !== 'active') {
        http_response_code(404);
        exit('Публикация не найдена');
    }

    $receiverId = (int) $offer['user_id'];

    if ($receiverId === $userId) {
        header('Location: dashboard.php?page=offer&id=' . $offerId . '&err=self');
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM requests WHERE offer_id = ? AND sender_id = ?');
    $stmt->execute([$offerId, $userId]);
    if ($stmt->fetch()) {
        header('Location: dashboard.php?page=offer&id=' . $offerId . '&err=dup');
        exit;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO requests (offer_id, sender_id, receiver_id, message, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$offerId, $userId, $receiverId, $message, 'pending']);
    } catch (PDOException $e) {
        header('Location: dashboard.php?page=offer&id=' . $offerId . '&err=dup');
        exit;
    }

    header('Location: dashboard.php?page=offer&id=' . $offerId . '&sent=1');
    exit;
}

if ($action === 'set_status') {
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $newStatus = trim($_POST['new_status'] ?? '');

    if (!in_array($newStatus, $allowedStatuses, true)) {
        http_response_code(400);
        exit('Недопустимый статус');
    }

    $stmt = $pdo->prepare('SELECT status FROM requests WHERE id = ? AND receiver_id = ?');
    $stmt->execute([$requestId, $userId]);
    $cur = $stmt->fetchColumn();
    if (!$cur) {
        http_response_code(403);
        exit('Действие недоступно');
    }

    if (in_array($cur, $finalStatuses, true) && $newStatus !== $cur) {
        header('Location: dashboard.php?page=requests_in&err=final');
        exit;
    }

    $stmt = $pdo->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND receiver_id = ?'
    );
    $stmt->execute([$newStatus, $requestId, $userId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        exit('Действие недоступно');
    }

    header('Location: dashboard.php?page=requests_in&done=1');
    exit;
}

if ($action === 'accept' || $action === 'reject') {
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $newStatus = ($action === 'accept') ? 'accepted' : 'rejected';

    $stmt = $pdo->prepare('SELECT status FROM requests WHERE id = ? AND receiver_id = ?');
    $stmt->execute([$requestId, $userId]);
    $cur = $stmt->fetchColumn();
    if (!$cur) {
        http_response_code(403);
        exit('Действие недоступно');
    }
    if (in_array($cur, $finalStatuses, true) && $newStatus !== $cur) {
        header('Location: dashboard.php?page=requests_in&err=final');
        exit;
    }

    $stmt = $pdo->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND receiver_id = ?'
    );
    $stmt->execute([$newStatus, $requestId, $userId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        exit('Действие недоступно');
    }

    header('Location: dashboard.php?page=requests_in&done=1');
    exit;
}

if ($action === 'cancel') {
    $requestId = (int) ($_POST['request_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT status FROM requests WHERE id = ? AND sender_id = ?');
    $stmt->execute([$requestId, $userId]);
    $cur = $stmt->fetchColumn();
    if (!$cur) {
        http_response_code(403);
        exit('Действие недоступно');
    }
    if (in_array($cur, $finalStatuses, true) && $cur !== 'cancelled') {
        header('Location: dashboard.php?page=requests_out&err=final');
        exit;
    }

    $stmt = $pdo->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND sender_id = ?'
    );
    $stmt->execute(['cancelled', $requestId, $userId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(403);
        exit('Действие недоступно');
    }

    header('Location: dashboard.php?page=requests_out&done=1');
    exit;
}

http_response_code(400);
exit('Неизвестное действие');
?>