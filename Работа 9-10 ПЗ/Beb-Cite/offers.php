<?php
// offers.php — модуль публикаций (CRUD)
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

$userId = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? 'catalog';
$message = '';
$error = '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'other');

    if ($title === '' || $description === '') {
        $error = 'Заголовок и описание обязательны.';
    } elseif (mb_strlen($title) > 150) {
        $error = 'Заголовок слишком длинный.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO offers (user_id, title, description, category, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $description, $category, 'active']);
        header('Location: offers.php?action=my&success=1');
        exit;
    }
}

if ($action === 'edit') {
    $offerId = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM offers WHERE id = ?');
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();

    if (!$offer || (int)$offer['user_id'] !== $userId) {
        http_response_code(403);
        exit('Доступ запрещён');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? 'other');

        if ($title === '' || $description === '') {
            $error = 'Заполните обязательные поля.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE offers
                 SET title = ?, description = ?, category = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$title, $description, $category, $offerId, $userId]);
            header('Location: offers.php?action=card&id=' . $offerId . '&updated=1');
            exit;
        }
    }
}

$offers = [];
$offer = null;

if ($action === 'catalog') {
    $stmt = $pdo->prepare(
        'SELECT o.*, u.name AS author FROM offers o
         JOIN users u ON u.id = o.user_id
         WHERE o.status = ? ORDER BY o.created_at DESC'
    );
    $stmt->execute(['active']);
    $offers = $stmt->fetchAll();
} elseif ($action === 'my') {
    $stmt = $pdo->prepare(
        'SELECT o.*, u.name AS author FROM offers o
         JOIN users u ON u.id = o.user_id
         WHERE o.user_id = ? ORDER BY o.created_at DESC'
    );
    $stmt->execute([$userId]);
    $offers = $stmt->fetchAll();
} elseif ($action === 'card') {
    $offerId = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT o.*, u.name AS author FROM offers o
         JOIN users u ON u.id = o.user_id
         WHERE o.id = ? AND o.status = ?'
    );
    $stmt->execute([$offerId, 'active']);
    $offer = $stmt->fetch();
    if (!$offer) {
        http_response_code(404);
        exit('Публикация не найдена');
    }
}

if (isset($_GET['success'])) $message = 'Публикация успешно создана!';
if (isset($_GET['updated'])) $message = 'Публикация обновлена!';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Публикации — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width: 700px;">
    <h1>Публикации</h1>
    <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div style="display:flex; gap:10px; margin-bottom:20px;">
        <a href="offers.php?action=catalog" class="btn">Каталог</a>
        <a href="offers.php?action=my" class="btn">Мои</a>
        <a href="offers.php?action=create" class="btn">Создать</a>
        <a href="dashboard.php" class="btn" style="background:#64748b;">В кабинет</a>
    </div>

    <?php if ($action === 'catalog' || $action === 'my'): ?>
        <?php foreach ($offers as $item): ?>
            <div class="profile-card" style="margin-bottom:15px;">
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= nl2br(htmlspecialchars(mb_substr($item['description'], 0, 160))) ?>...</p>
                <p style="font-size:12px;color:#64748b;">Автор: <?= htmlspecialchars($item['author']) ?> | <?= htmlspecialchars($item['created_at']) ?></p>
                <a href="offers.php?action=card&id=<?= (int)$item['id'] ?>" class="btn">Подробнее</a>
            </div>
        <?php endforeach; ?>
        <?php if (empty($offers)): ?><p>Публикаций пока нет.</p><?php endif; ?>

    <?php elseif ($action === 'card' && $offer): ?>
        <div class="profile-card">
            <h2><?= htmlspecialchars($offer['title']) ?></h2>
            <p style="color:#64748b;">Автор: <?= htmlspecialchars($offer['author']) ?></p>
            <hr class="divider">
            <p><?= nl2br(htmlspecialchars($offer['description'])) ?></p>
            <p style="font-size:12px;color:#94a3b8;">Категория: <?= htmlspecialchars($offer['category']) ?> | Создано: <?= htmlspecialchars($offer['created_at']) ?></p>
        </div>

        <?php if ((int)$offer['user_id'] === $userId): ?>
            <a href="offers.php?action=edit&id=<?= (int)$offer['id'] ?>" class="btn">Редактировать</a>
            <form method="POST" action="offer_delete.php" onsubmit="return confirm('Удалить публикацию?');" style="margin-top:10px;">
                <input type="hidden" name="id" value="<?= (int)$offer['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="btn" style="background:#ef4444;">Удалить</button>
            </form>
        <?php endif; ?>

    <?php elseif ($action === 'create' || $action === 'edit'): ?>
        <?php
        $isEdit = ($action === 'edit');
        $valTitle = $isEdit ? $offer['title'] : ($_POST['title'] ?? '');
        $valDesc  = $isEdit ? $offer['description'] : ($_POST['description'] ?? '');
        $valCat   = $isEdit ? $offer['category'] : ($_POST['category'] ?? 'other');
        $formAction = $isEdit ? 'offers.php?action=edit&id=' . (int)$offer['id'] : 'offers.php?action=create';
        ?>
        <form method="POST" action="<?= htmlspecialchars($formAction) ?>">
            <div class="form-group">
                <label>Заголовок:</label>
                <input type="text" name="title" required maxlength="150" value="<?= htmlspecialchars($valTitle) ?>">
            </div>
            <div class="form-group">
                <label>Описание:</label>
                <textarea name="description" rows="5" required><?= htmlspecialchars($valDesc) ?></textarea>
            </div>
            <div class="form-group">
                <label>Категория:</label>
                <select name="category">
                    <?php foreach (['study'=>'Учёба','code'=>'Программирование','other'=>'Другое'] as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= $valCat === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить' : 'Создать' ?></button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>