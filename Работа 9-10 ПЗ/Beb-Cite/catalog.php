<?php
// catalog.php — публичный каталог (доступен гостям)
session_start();
require_once 'db.php';

$isAuth = isset($_SESSION['user_id']);
$userId = $isAuth ? (int)$_SESSION['user_id'] : 0;

$filters = [
    'q'        => trim($_GET['q'] ?? ''),
    'type'     => trim($_GET['type'] ?? ''),
    'category' => trim($_GET['category'] ?? ''),
    'sort'     => trim($_GET['sort'] ?? 'created_at'),
    'dir'      => trim($_GET['dir'] ?? 'desc'),
];

$allowedSort = ['created_at' => 'o.created_at', 'title' => 'o.title'];
$sortKey = $allowedSort[$filters['sort']] ?? 'o.created_at';
$dir = (strtolower($filters['dir']) === 'asc') ? 'ASC' : 'DESC';

$allowedTypes = ['help', 'skill', 'request'];
$allowedCats  = ['study', 'code', 'other'];

$where  = ['o.status = ?'];
$params = ['active'];

if ($filters['q'] !== '') {
    $where[] = '(o.title LIKE ? OR o.description LIKE ?)';
    $params[] = '%' . $filters['q'] . '%';
    $params[] = '%' . $filters['q'] . '%';
}
if ($filters['type'] !== '' && in_array($filters['type'], $allowedTypes, true)) {
    $where[] = 'o.type = ?';
    $params[] = $filters['type'];
}
if ($filters['category'] !== '' && in_array($filters['category'], $allowedCats, true)) {
    $where[] = 'o.category = ?';
    $params[] = $filters['category'];
}

$whereSql = implode(' AND ', $where);

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM offers o WHERE $whereSql");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

$perPage = 6;
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$totalPages = max(1, (int)ceil($total / $perPage));
if ($currentPage > $totalPages) $currentPage = 1;
$offset = ($currentPage - 1) * $perPage;

$sql = "SELECT o.id, o.title, o.description, o.type, o.category, o.image, o.created_at, u.name AS author
        FROM offers o
        JOIN users u ON u.id = o.user_id
        WHERE $whereSql
        ORDER BY $sortKey $dir
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge($params, [$perPage, $offset]));
$offers = $stmt->fetchAll();

function renderOfferImage($image, $title = '') {
    if (!empty($image) && file_exists(__DIR__ . '/' . $image)) {
        return '<div class="offer-image-wrap" style="width:100%;max-width:100%;overflow:hidden;border-radius:12px;margin-bottom:12px;background:#f1f5f9;">'
             . '<img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($title) . '" '
             . 'style="width:100%;height:220px;object-fit:cover;display:block;">'
             . '</div>';
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Каталог — Колледж.Банк</title>
    <link rel="icon" type="image/png" href="vber.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: block;
            padding: 24px 12px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 25px;
        }
        .offer-card {
            overflow: hidden;
            box-sizing: border-box;
        }
        .offer-card h3 {
            word-break: break-word;
        }
        .offer-card p {
            word-break: break-word;
        }
        .offer-meta {
            word-break: break-word;
        }
        .catalog-form .btn,
        .offer-card .btn {
            width: 100%;
            box-sizing: border-box;
        }
        .catalog-form select,
        .catalog-form input {
            box-sizing: border-box;
        }
    </style>
</head>
<body>
<div class="container" style="max-width: 600px;">
    <h1>Колледж.Банк</h1>
    <h2>Каталог публикаций</h2>

    <div style="display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
        <?php if ($isAuth): ?>
            <a href="dashboard.php" class="btn" style="width:auto; padding:8px 14px; margin:0;">В кабинет</a>
        <?php else: ?>
            <a href="login.php" class="btn" style="width:auto; padding:8px 14px; margin:0;">Войти</a>
            <a href="index.php" class="btn" style="width:auto; padding:8px 14px; margin:0; background:#64748b;">Регистрация</a>
        <?php endif; ?>
    </div>

    <form method="GET" action="catalog.php" class="catalog-form">
        <div class="form-group">
            <label for="q">Поиск:</label>
            <input type="text" id="q" name="q" placeholder="Слово в названии или описании" value="<?= htmlspecialchars($filters['q']) ?>">
        </div>
        <div class="form-group">
            <label for="type">Тип:</label>
            <select id="type" name="type">
                <option value="">Все</option>
                <option value="help"    <?= $filters['type'] === 'help' ? 'selected' : '' ?>>Помощь</option>
                <option value="skill"   <?= $filters['type'] === 'skill' ? 'selected' : '' ?>>Навык</option>
                <option value="request" <?= $filters['type'] === 'request' ? 'selected' : '' ?>>Запрос</option>
            </select>
        </div>
        <div class="form-group">
            <label for="category">Категория:</label>
            <select id="category" name="category">
                <option value="">Все</option>
                <option value="study" <?= $filters['category'] === 'study' ? 'selected' : '' ?>>Учёба</option>
                <option value="code"  <?= $filters['category'] === 'code' ? 'selected' : '' ?>>Программирование</option>
                <option value="other" <?= $filters['category'] === 'other' ? 'selected' : '' ?>>Другое</option>
            </select>
        </div>
        <div class="form-group">
            <label for="sort">Сортировка:</label>
            <select id="sort" name="sort">
                <option value="created_at" <?= $filters['sort'] === 'created_at' ? 'selected' : '' ?>>По дате</option>
                <option value="title"      <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>По названию</option>
            </select>
        </div>
        <div class="form-group">
            <label for="dir">Направление:</label>
            <select id="dir" name="dir">
                <option value="desc" <?= $filters['dir'] === 'desc' ? 'selected' : '' ?>>Убывание</option>
                <option value="asc"  <?= $filters['dir'] === 'asc' ? 'selected' : '' ?>>Возрастание</option>
            </select>
        </div>
        <button type="submit" class="btn">🔍 Найти</button>
        <a href="catalog.php" class="btn" style="background-color: #64748b; margin-top: 10px;">Сброс</a>
    </form>

    <?php if (empty($offers)): ?>
        <p>Публикаций не найдено.</p>
    <?php else: ?>
        <?php foreach ($offers as $item): ?>
            <div class="offer-card">
                <?= renderOfferImage($item['image'], $item['title']) ?>
                <h3><?= htmlspecialchars($item['title']) ?></h3>
                <p><?= nl2br(htmlspecialchars(mb_substr($item['description'], 0, 160))) ?>...</p>
                <p class="offer-meta">
                    Автор: <?= htmlspecialchars($item['author']) ?> |
                    Тип: <?= htmlspecialchars($item['type']) ?> |
                    Категория: <?= htmlspecialchars($item['category']) ?> |
                    <?= htmlspecialchars($item['created_at']) ?>
                </p>
                <?php if ($isAuth): ?>
                    <a href="dashboard.php?page=offer&id=<?= (int)$item['id'] ?>" class="btn">Подробнее</a>
                <?php else: ?>
                    <a href="login.php" class="btn">Войти, чтобы откликнуться</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($totalPages > 1): ?>
            <div style="display:flex; gap:8px; justify-content:center; margin:16px 0; flex-wrap:wrap;">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php
                    $qs = $_GET;
                    $qs['p'] = $i;
                    $url = 'catalog.php?' . http_build_query($qs);
                    ?>
                    <a href="<?= htmlspecialchars($url) ?>"
                       class="btn"
                       style="width:auto; padding:6px 12px; margin:0; <?= $i === $currentPage ? '' : 'background:#cbd5e1; color:#1e293b;' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>