<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Каталог (MVC) — Колледж.Банк</title>
    <link rel="stylesheet" href="../../style.css">
    <style>
        body { display: block; padding: 24px 12px; }
        .container { max-width: 600px; margin: 0 auto; padding: 25px; }
        .offer-card { overflow: hidden; box-sizing: border-box; }
        .offer-image-wrap {
            width: 100%;
            overflow: hidden;
            border-radius: 12px;
            margin-bottom: 12px;
            background: #f1f5f9;
        }
        .offer-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }
    </style>
</head>
<body>
<div class="container" style="max-width: 600px;">
    <h1>Колледж.Банк</h1>
    <h2>Каталог публикаций (MVC)</h2>

    <?php if (empty($offers)): ?>
        <p>Публикаций не найдено.</p>
    <?php else: ?>
        <?php foreach ($offers as $offer): ?>
            <article class="offer-card">
                <?php if (!empty($offer['image']) && file_exists(__DIR__ . '/../../../../' . $offer['image'])): ?>
                    <div class="offer-image-wrap">
                        <img class="offer-image"
                             src="../../<?= htmlspecialchars($offer['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($offer['title'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                <?php endif; ?>

                <h3><?= htmlspecialchars($offer['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= nl2br(htmlspecialchars(mb_substr($offer['description'], 0, 160), ENT_QUOTES, 'UTF-8')) ?>...</p>
                <p class="offer-meta">
                    Автор: <?= htmlspecialchars($offer['author'], ENT_QUOTES, 'UTF-8') ?> |
                    Тип: <?= htmlspecialchars($offer['type'], ENT_QUOTES, 'UTF-8') ?> |
                    Категория: <?= htmlspecialchars($offer['category'], ENT_QUOTES, 'UTF-8') ?> |
                    <?= htmlspecialchars($offer['created_at'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <p style="margin-top:20px;">
        <a href="../catalog.php" class="btn" style="background:#64748b;">← Назад в основной каталог</a>
    </p>
</div>
</body>
</html>