<?php
// dashboard.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$userId = (int) $_SESSION['user_id'];
$message = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$uploadDir = __DIR__ . '/uploads/avatars/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$offerImgDir = __DIR__ . '/uploads/offers/';
if (!is_dir($offerImgDir)) mkdir($offerImgDir, 0777, true);

$page = $_GET['page'] ?? 'main';

function handleOfferImageUpload($fileInputName, $dir, &$error = null) {
    if (empty($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$fileInputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Ошибка загрузки файла.';
        return null;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        $error = 'Файл слишком большой (макс. 5 МБ).';
        return null;
    }
    $info = getimagesize($file['tmp_name']);
    if (!$info) {
        $error = 'Файл не является изображением.';
        return null;
    }
    $extMap = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!isset($extMap[$info[2]])) {
        $error = 'Неподдерживаемый формат изображения.';
        return null;
    }
    $ext = $extMap[$info[2]];
    $newName = md5(time() . uniqid()) . '.' . $ext;
    $dest = $dir . $newName;

    if (function_exists('imagecreatetruecolor')) {
        $src = null;
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($file['tmp_name']); break;
            case IMAGETYPE_PNG:  $src = imagecreatefrompng($file['tmp_name']); break;
            case IMAGETYPE_GIF:  $src = imagecreatefromgif($file['tmp_name']); break;
            case IMAGETYPE_WEBP: $src = imagecreatefromwebp($file['tmp_name']); break;
        }
        if ($src) {
            $w = imagesx($src);
            $h = imagesy($src);
            $maxW = 800; $maxH = 450;
            $ratio = min($maxW / $w, $maxH / $h, 1);
            $newW = (int)($w * $ratio);
            $newH = (int)($h * $ratio);
            $dst = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
            switch ($info[2]) {
                case IMAGETYPE_JPEG: imagejpeg($dst, $dest, 88); break;
                case IMAGETYPE_PNG:  imagepng($dst, $dest); break;
                case IMAGETYPE_GIF:  imagegif($dst, $dest); break;
                case IMAGETYPE_WEBP: imagewebp($dst, $dest, 88); break;
            }
            imagedestroy($src);
            imagedestroy($dst);
        } else {
            move_uploaded_file($file['tmp_name'], $dest);
        }
    } else {
        move_uploaded_file($file['tmp_name'], $dest);
    }

    if (!file_exists($dest)) {
        $error = 'Не удалось сохранить файл.';
        return null;
    }
    return $newName;
}

if ($page === 'offer_create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Неверный CSRF-токен');
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = trim($_POST['type'] ?? 'help');
    $category = trim($_POST['category'] ?? 'other');
    $imagePath = null;

    if ($title === '' || $description === '') {
        $message = '<div class="alert error">Заголовок и описание обязательны.</div>';
    } elseif (mb_strlen($title) > 150) {
        $message = '<div class="alert error">Заголовок слишком длинный (макс. 150 символов).</div>';
    } else {
        $uploadErr = null;
        $newImg = handleOfferImageUpload('offer_image', $offerImgDir, $uploadErr);
        if ($uploadErr) {
            $message = '<div class="alert error">' . htmlspecialchars($uploadErr) . '</div>';
        } else {
            if ($newImg) $imagePath = 'uploads/offers/' . $newImg;
            $stmt = $pdo->prepare(
                'INSERT INTO offers (user_id, title, description, type, category, status, image)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $title, $description, $type, $category, 'active', $imagePath]);
            header('Location: dashboard.php?page=my_offers&success=1');
            exit;
        }
    }
}

if ($page === 'offer_edit') {
    $offerId = (int) ($_GET['id'] ?? 0);

    if ($offerId <= 0) {
        header('Location: dashboard.php?page=my_offers');
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM offers WHERE id = ?');
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch();

    if (!$offer) {
        header('Location: dashboard.php?page=my_offers');
        exit;
    }

    if ((int) $offer['user_id'] !== $userId) {
        http_response_code(403);
        exit('Доступ запрещён');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = trim($_POST['type'] ?? 'help');
        $category = trim($_POST['category'] ?? 'other');
        $imagePath = $offer['image'];

        if ($title === '' || $description === '') {
            $message = '<div class="alert error">Заполните обязательные поля.</div>';
        } else {
            $uploadErr = null;
            $newImg = handleOfferImageUpload('offer_image', $offerImgDir, $uploadErr);
            if ($uploadErr) {
                $message = '<div class="alert error">' . htmlspecialchars($uploadErr) . '</div>';
            } else {
                if ($newImg) $imagePath = 'uploads/offers/' . $newImg;
                $stmt = $pdo->prepare(
                    'UPDATE offers
                     SET title = ?, description = ?, type = ?, category = ?, image = ?,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$title, $description, $type, $category, $imagePath, $offerId, $userId]);
                header('Location: dashboard.php?page=offer&id=' . $offerId . '&updated=1');
                exit;
            }
        }
    }
}

$offers = [];
$offer = null;

if ($page === 'my_offers') {
    $stmt = $pdo->prepare(
        'SELECT o.*, u.name AS author FROM offers o
         JOIN users u ON u.id = o.user_id
         WHERE o.user_id = ? ORDER BY o.created_at DESC'
    );
    $stmt->execute([$userId]);
    $offers = $stmt->fetchAll();
} elseif ($page === 'offer') {
    $offerId = (int) ($_GET['id'] ?? 0);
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

if (isset($_GET['success'])) $message = '<div class="alert success">Публикация успешно создана!</div>';
if (isset($_GET['updated'])) $message = '<div class="alert success">Публикация обновлена!</div>';
if (isset($_GET['sent']))    $message = '<div class="alert success">Заявка отправлена!</div>';
if (isset($_GET['done']))    $message = '<div class="alert success">Статус обновлён!</div>';
if (isset($_GET['err'])) {
    $errMap = [
        'message' => 'Введите сообщение (до 1000 символов).',
        'self'    => 'Нельзя отправить заявку на свою публикацию.',
        'dup'     => 'Вы уже отправляли заявку на эту публикацию.',
        'final'   => 'Заявка уже в финальном статусе — смена запрещена.',
    ];
    $errText = $errMap[$_GET['err']] ?? 'Ошибка.';
    $message = '<div class="alert error">' . htmlspecialchars($errText) . '</div>';
}

$catalogOffers = [];
$totalPages = 1;
$currentPage = 1;

$filters = [
    'q'        => trim($_GET['q'] ?? ''),
    'type'     => trim($_GET['type'] ?? ''),
    'category' => trim($_GET['category'] ?? ''),
    'sort'     => trim($_GET['sort'] ?? 'created_at'),
    'dir'      => trim($_GET['dir'] ?? 'desc'),
];

if ($page === 'offers') {
    $allowedSort = [
        'created_at' => 'o.created_at',
        'title'      => 'o.title',
    ];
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
    $total = (int) $stmtCount->fetchColumn();

    $perPage = 6;
    $currentPage = max(1, (int) ($_GET['p'] ?? 1));
    if ($currentPage > 1 && $currentPage > (int) ceil($total / $perPage)) {
        $currentPage = 1;
    }
    $totalPages = max(1, (int) ceil($total / $perPage));
    $offset = ($currentPage - 1) * $perPage;

    $sql = "SELECT o.id, o.title, o.description, o.type, o.category, o.image, o.created_at, u.name AS author
            FROM offers o
            JOIN users u ON u.id = o.user_id
            WHERE $whereSql
            ORDER BY $sortKey $dir
            LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($params, [$perPage, $offset]));
    $catalogOffers = $stmt->fetchAll();
}

$incomingRequests = [];
$outgoingRequests = [];

if ($page === 'requests_in') {
    $stmt = $pdo->prepare(
        'SELECT r.*, o.title AS offer_title, u.name AS sender_name
         FROM requests r
         JOIN offers o ON o.id = r.offer_id
         JOIN users u ON u.id = r.sender_id
         WHERE r.receiver_id = ?
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([$userId]);
    $incomingRequests = $stmt->fetchAll();
} elseif ($page === 'requests_out') {
    $stmt = $pdo->prepare(
        'SELECT r.*, o.title AS offer_title, u.name AS receiver_name
         FROM requests r
         JOIN offers o ON o.id = r.offer_id
         JOIN users u ON u.id = r.receiver_id
         WHERE r.sender_id = ?
         ORDER BY r.created_at DESC'
    );
    $stmt->execute([$userId]);
    $outgoingRequests = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($page, ['main', 'profile', 'edit'], true)) {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Неверный CSRF-токен');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $avatarPath = null;

    if (empty($name)) {
        $message = '<div class="alert error">Имя не может быть пустым.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert error">Введите корректный email.</div>';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            $message = '<div class="alert error">Этот email уже занят другим пользователем.</div>';
        } else {
            if (!empty($_POST['avatar_base64'])) {
                $base64_string = $_POST['avatar_base64'];
                if (preg_match('/^data:image\/(\w+);base64,/', $base64_string, $type)) {
                    $base64_string = substr($base64_string, strpos($base64_string, ',') + 1);
                    $type = strtolower($type[1]);
                    if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png', 'webp'])) {
                        $message = '<div class="alert error">Неподдерживаемый формат.</div>';
                    } else {
                        $decoded_image = base64_decode($base64_string);
                        if ($decoded_image !== false) {
                            $newFileName = md5(time() . uniqid()) . '.' . $type;
                            $dest_path = $uploadDir . $newFileName;
                            if (file_put_contents($dest_path, $decoded_image)) {
                                $avatarPath = 'uploads/avatars/' . $newFileName;
                            } else {
                                $message = '<div class="alert error">Ошибка записи файла.</div>';
                            }
                        }
                    }
                }
            }

            if (empty($message)) {
                if ($avatarPath) {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, bio = ?, skills = ?, avatar = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $bio, $skills, $avatarPath, $userId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, bio = ?, skills = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $bio, $skills, $userId]);
                }
                $_SESSION['user_name'] = $name;
                header('Location: dashboard.php?page=profile&success=1');
                exit;
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT name, email, bio, skills, avatar, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$page = $_GET['page'] ?? 'main';
if (isset($_GET['success']) && in_array($page, ['profile', 'main', 'edit'], true)) {
    $message = '<div class="alert success">Профиль успешно обновлён!</div>';
}

function renderAvatar($user) {
    if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])) {
        return '<img src="' . htmlspecialchars($user['avatar']) . '" alt="Аватар" class="avatar-img">';
    } else {
        $initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
        return '<div class="avatar-placeholder">' . $initial . '</div>';
    }
}

function renderOfferImage($image, $title = '') {
    if (!empty($image) && file_exists(__DIR__ . '/' . $image)) {
        return '<div class="offer-image-wrap"><img src="' . htmlspecialchars($image) . '" alt="' . htmlspecialchars($title) . '" class="offer-image"></div>';
    }
    return '';
}

function statusLabel($s) {
    $map = [
        'pending'     => 'Ожидает',
        'in_progress' => 'В работе',
        'accepted'    => 'Принята',
        'rejected'    => 'Отклонена',
        'cancelled'   => 'Отменена',
    ];
    return $map[$s] ?? $s;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет - Колледж.Банк</title>
    <link rel="icon" type="image/png" href="vber.png">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <style>
        .modal { display: none; position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(15,23,42,0.65); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-content { background-color: #fff; padding: 20px; border-radius: 12px; width: 90%; max-width: 500px; text-align: center; }
        .img-container { max-width: 100%; max-height: 400px; margin-bottom: 20px; background: #f8fafc; display: flex; justify-content: center; }
        .img-container img { max-width: 100%; max-height: 400px; display: block; }
        .cropper-view-box, .cropper-face { border-radius: 50%; }
        .offer-image-wrap { width: 100%; border-radius: 12px; overflow: hidden; margin-bottom: 12px; background: #f1f5f9; }
        .offer-image { width: 100%; max-height: 260px; object-fit: cover; display: block; }
        .catalog-form { background: #fff; border-radius: 12px; padding: 18px; box-shadow: 0 4px 15px rgba(99,102,241,0.08); margin-bottom: 20px; }
        .request-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 4px 15px rgba(99,102,241,0.08); margin-bottom:12px; }
        .request-status { display:inline-block; padding:2px 10px; border-radius:20px; font-size:12px; font-weight:600; }
        .status-pending { background:#fef3c7; color:#92400e; }
        .status-in_progress { background:#dbeafe; color:#1e40af; }
        .status-accepted { background:#dcfce7; color:#166534; }
        .status-rejected { background:#fee2e2; color:#991b1b; }
        .status-cancelled { background:#e2e8f0; color:#475569; }
    </style>
</head>
<body>
    <div class="container" style="max-width: 600px;">

        <?php if ($page === 'main'): ?>
            <h1>Главная страница</h1>
            <div style="text-align: center; margin: 30px 0;">
                <div class="avatar-container" style="width: 80px; height: 80px; margin: 0 auto 15px; font-size: 32px;">
                    <?= renderAvatar($user) ?>
                </div>
                <p style="font-size: 18px;">Добро пожаловать, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>!</p>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 30px;">
                <a href="dashboard.php?page=profile" class="btn">👤 Мой профиль</a>
                <a href="dashboard.php?page=offers" class="btn">📋 Каталог публикаций</a>
                <a href="catalog.php" class="btn" style="background:#64748b;">🌐 Публичный каталог</a>
                <a href="dashboard.php?page=my_offers" class="btn">📝 Мои публикации</a>
                <a href="dashboard.php?page=offer_create" class="btn">➕ Создать публикацию</a>
                <a href="dashboard.php?page=requests_in" class="btn">📥 Входящие заявки</a>
                <a href="dashboard.php?page=requests_out" class="btn">📤 Исходящие заявки</a>
                <a href="logout.php" class="btn" style="background-color: #ef4444;">Выйти из системы</a>
            </div>

        <?php elseif ($page === 'profile'): ?>
            <h1 style="margin-bottom: 20px;">Мой профиль</h1>
            <?= $message ?>
            <div class="profile-card">
                <div class="profile-header">
                    <div class="avatar-container"><?= renderAvatar($user) ?></div>
                    <div class="profile-title">
                        <h2><?= htmlspecialchars($user['name']) ?></h2>
                        <p class="email-text"><?= htmlspecialchars($user['email']) ?></p>
                        <p class="date-text">Дата регистрации: <?= htmlspecialchars($user['created_at']) ?></p>
                    </div>
                </div>
                <hr class="divider">
                <div class="profile-body">
                    <div class="info-block"><strong>О себе:</strong><p><?= nl2br(htmlspecialchars($user['bio'] ?: 'Не заполнено')) ?></p></div>
                    <div class="info-block"><strong>Навыки:</strong><p><?= nl2br(htmlspecialchars($user['skills'] ?: 'Не заполнено')) ?></p></div>
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 20px;">
                <a href="dashboard.php?page=edit" class="btn">✏️ Редактировать профиль</a>
                <a href="dashboard.php" class="btn" style="background-color: #64748b;">На главную</a>
            </div>

        <?php elseif ($page === 'edit'): ?>
            <h1 style="margin-bottom: 20px;">Редактирование</h1>
            <?= $message ?>
            <form id="editForm" action="dashboard.php?page=edit" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="avatar_base64" id="avatarBase64Input">
                <div class="form-group" style="text-align: center;">
                    <label style="margin-bottom: 10px; display: block;">Аватар</label>
                    <div class="avatar-container" style="width: 100px; height: 100px; margin: 0 auto 15px; font-size: 40px;">
                        <?= renderAvatar($user) ?>
                    </div>
                    <label for="avatarInput" class="btn" style="background-color: #e2e8f0; color: #333; cursor: pointer; font-size: 14px; padding: 8px;">Загрузить новое фото</label>
                    <input type="file" id="avatarInput" accept="image/*" style="display: none;">
                    <span id="file-name" style="display: block; margin-top: 5px; font-size: 12px; color: #64748b;"></span>
                </div>
                <div class="form-group" style="margin-top: 25px;">
                    <label for="name">Имя:</label>
                    <input type="text" id="name" name="name" required value="<?= htmlspecialchars($user['name']) ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>">
                </div>
                <div class="form-group">
                    <label for="bio">О себе:</label>
                    <textarea id="bio" name="bio" rows="3"><?= htmlspecialchars($user['bio']) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="skills">Навыки:</label>
                    <textarea id="skills" name="skills" rows="3"><?= htmlspecialchars($user['skills']) ?></textarea>
                </div>
                <button type="submit" class="btn">Сохранить изменения</button>
                <a href="dashboard.php?page=profile" class="btn" style="background-color: #64748b; margin-top: 10px;">Отмена</a>
            </form>

            <div id="cropperModal" class="modal">
                <div class="modal-content">
                    <h3 style="margin-bottom: 15px;">Настройте аватар</h3>
                    <div class="img-container"><img id="imageToCrop" src="" alt=""></div>
                    <button type="button" id="cropSaveBtn" class="btn">Применить</button>
                    <button type="button" id="cropCancelBtn" class="btn" style="background-color: #64748b; margin-top: 10px;">Отмена</button>
                </div>
            </div>

            <script>
                let cropper;
                const avatarInput = document.getElementById('avatarInput');
                const cropperModal = document.getElementById('cropperModal');
                const imageToCrop = document.getElementById('imageToCrop');
                const cropSaveBtn = document.getElementById('cropSaveBtn');
                const cropCancelBtn = document.getElementById('cropCancelBtn');
                const avatarBase64Input = document.getElementById('avatarBase64Input');
                const fileNameDisplay = document.getElementById('file-name');

                avatarInput.addEventListener('change', function (e) {
                    const files = e.target.files;
                    if (files && files.length > 0) {
                        const reader = new FileReader();
                        reader.onload = function (event) {
                            imageToCrop.src = event.target.result;
                            cropperModal.style.display = 'flex';
                            if (cropper) cropper.destroy();
                            cropper = new Cropper(imageToCrop, {
                                aspectRatio: 1, viewMode: 1, dragMode: 'move',
                                autoCropArea: 0.8, restore: false, guides: false,
                                center: false, highlight: false, cropBoxMovable: false,
                                cropBoxResizable: false, toggleDragModeOnDblclick: false,
                            });
                        };
                        reader.readAsDataURL(files[0]);
                    }
                });

                cropSaveBtn.addEventListener('click', function () {
                    if (cropper) {
                        const canvas = cropper.getCroppedCanvas({ width: 300, height: 300 });
                        avatarBase64Input.value = canvas.toDataURL('image/jpeg', 0.9);
                        fileNameDisplay.textContent = "Фото выбрано и обрезано!";
                        cropperModal.style.display = 'none';
                        cropper.destroy();
                    }
                });

                cropCancelBtn.addEventListener('click', function () {
                    cropperModal.style.display = 'none';
                    avatarInput.value = '';
                    if (cropper) cropper.destroy();
                });
            </script>

        <?php elseif ($page === 'offers'): ?>
            <h1 style="margin-bottom: 20px;">Каталог публикаций</h1>
            <?= $message ?>

            <form method="GET" action="dashboard.php" class="catalog-form">
                <input type="hidden" name="page" value="offers">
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
                <a href="dashboard.php?page=offers" class="btn" style="background-color: #64748b; margin-top: 10px;">Сброс</a>
            </form>

            <div style="margin-top: 20px;">
                <a href="dashboard.php?page=offer_create" class="btn" style="margin-bottom: 20px;">➕ Создать публикацию</a>
                <?php if (empty($catalogOffers)): ?>
                    <p>Публикаций не найдено.</p>
                <?php else: ?>
                    <?php foreach ($catalogOffers as $item): ?>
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
                            <a href="dashboard.php?page=offer&id=<?= (int) $item['id'] ?>" class="btn">Подробнее</a>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($totalPages > 1): ?>
                        <div style="display:flex; gap:8px; justify-content:center; margin:16px 0; flex-wrap:wrap;">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php
                                $qs = $_GET;
                                $qs['p'] = $i;
                                $url = 'dashboard.php?' . http_build_query($qs);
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
            <a href="dashboard.php" class="btn" style="background-color: #64748b; margin-top: 10px;">На главную</a>

        <?php elseif ($page === 'my_offers'): ?>
            <h1 style="margin-bottom: 20px;">Мои публикации</h1>
            <?= $message ?>
            <a href="dashboard.php?page=offer_create" class="btn" style="margin-bottom: 20px;">➕ Создать публикацию</a>
            <?php if (empty($offers)): ?>
                <p>Публикаций пока нет.</p>
            <?php else: ?>
                <?php foreach ($offers as $item): ?>
                    <div class="offer-card">
                        <?= renderOfferImage($item['image'], $item['title']) ?>
                        <h3><?= htmlspecialchars($item['title']) ?></h3>
                        <p><?= nl2br(htmlspecialchars(mb_substr($item['description'], 0, 160))) ?>...</p>
                        <p class="offer-meta">
                            Автор: <?= htmlspecialchars($item['author']) ?> |
                            Категория: <?= htmlspecialchars($item['category']) ?> |
                            <?= htmlspecialchars($item['created_at']) ?>
                        </p>
                        <a href="dashboard.php?page=offer&id=<?= (int) $item['id'] ?>" class="btn">Подробнее</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="dashboard.php" class="btn" style="background-color: #64748b; margin-top: 10px;">На главную</a>

        <?php elseif ($page === 'offer' && $offer): ?>
            <h1 style="margin-bottom: 20px;">Публикация</h1>
            <?= $message ?>
            <div class="profile-card">
                <?= renderOfferImage($offer['image'], $offer['title']) ?>
                <h2><?= htmlspecialchars($offer['title']) ?></h2>
                <p class="offer-meta">Автор: <?= htmlspecialchars($offer['author']) ?></p>
                <hr class="divider">
                <p><?= nl2br(htmlspecialchars($offer['description'])) ?></p>
                <p class="offer-meta">
                    Тип: <?= htmlspecialchars($offer['type']) ?> |
                    Категория: <?= htmlspecialchars($offer['category']) ?> |
                    Создано: <?= htmlspecialchars($offer['created_at']) ?>
                    <?php if (!empty($offer['updated_at'])): ?>
                        | Обновлено: <?= htmlspecialchars($offer['updated_at']) ?>
                    <?php endif; ?>
                </p>
            </div>

            <?php if ((int) $offer['user_id'] === $userId): ?>
                <a href="dashboard.php?page=offer_edit&id=<?= (int) $offer['id'] ?>" class="btn">✏️ Редактировать</a>
                <form method="POST" action="offer_delete.php" onsubmit="return confirm('Удалить публикацию?');" style="margin-top: 10px;">
                    <input type="hidden" name="id" value="<?= (int) $offer['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <button type="submit" class="btn" style="background-color: #ef4444;">🗑 Удалить</button>
                </form>
            <?php else: ?>
                <div class="profile-card" style="margin-top: 15px;">
                    <h3>Откликнуться на публикацию</h3>
                    <form method="POST" action="request_action.php">
                        <input type="hidden" name="action" value="send">
                        <input type="hidden" name="offer_id" value="<?= (int) $offer['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <div class="form-group">
                            <label for="message">Сообщение:</label>
                            <textarea id="message" name="message" rows="3" required maxlength="1000"></textarea>
                        </div>
                        <button type="submit" class="btn">Отправить заявку</button>
                    </form>
                </div>
            <?php endif; ?>

            <a href="dashboard.php?page=offers" class="btn" style="background-color: #64748b; margin-top: 10px;">К каталогу</a>

        <?php elseif ($page === 'offer_create' || $page === 'offer_edit'): ?>
            <?php
            $isEdit = ($page === 'offer_edit');
            $valTitle = $isEdit ? ($offer['title'] ?? '') : ($_POST['title'] ?? '');
            $valDesc  = $isEdit ? ($offer['description'] ?? '') : ($_POST['description'] ?? '');
            $valType  = $isEdit ? ($offer['type'] ?? 'help') : ($_POST['type'] ?? 'help');
            $valCat   = $isEdit ? ($offer['category'] ?? 'other') : ($_POST['category'] ?? 'other');
            $curImg   = $isEdit ? ($offer['image'] ?? '') : '';
            $formAction = $isEdit
                ? 'dashboard.php?page=offer_edit&id=' . (int) ($offer['id'] ?? 0)
                : 'dashboard.php?page=offer_create';
            ?>
            <h1 style="margin-bottom: 20px;"><?= $isEdit ? 'Редактирование публикации' : 'Создание публикации' ?></h1>
            <?= $message ?>
            <form method="POST" action="<?= htmlspecialchars($formAction) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <div class="form-group" style="text-align: center;">
                    <label style="margin-bottom: 10px; display: block;">Фото публикации</label>
                    <?php if ($curImg && file_exists(__DIR__ . '/' . $curImg)): ?>
                        <div class="offer-image-wrap" style="margin-bottom: 12px;">
                            <img src="<?= htmlspecialchars($curImg) ?>" alt="" class="offer-image">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="offer_image" accept="image/*" style="display:block; width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:10px; background:#f8fafc;">
                </div>
                <div class="form-group">
                    <label for="title">Заголовок:</label>
                    <input type="text" id="title" name="title" required maxlength="150" value="<?= htmlspecialchars($valTitle) ?>">
                </div>
                <div class="form-group">
                    <label for="description">Описание:</label>
                    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars($valDesc) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="type">Тип:</label>
                    <select id="type" name="type">
                        <option value="help"    <?= $valType === 'help' ? 'selected' : '' ?>>Помощь</option>
                        <option value="skill"   <?= $valType === 'skill' ? 'selected' : '' ?>>Навык</option>
                        <option value="request" <?= $valType === 'request' ? 'selected' : '' ?>>Запрос</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="category">Категория:</label>
                    <select id="category" name="category">
                        <option value="study" <?= $valCat === 'study' ? 'selected' : '' ?>>Учёба</option>
                        <option value="code"  <?= $valCat === 'code' ? 'selected' : '' ?>>Программирование</option>
                        <option value="other" <?= $valCat === 'other' ? 'selected' : '' ?>>Другое</option>
                    </select>
                </div>
                <button type="submit" class="btn"><?= $isEdit ? 'Сохранить изменения' : 'Создать' ?></button>
                <a href="dashboard.php?page=my_offers" class="btn" style="background-color: #64748b; margin-top: 10px;">Отмена</a>
            </form>

        <?php elseif ($page === 'requests_in'): ?>
            <h1 style="margin-bottom: 20px;">Входящие заявки</h1>
            <?= $message ?>
            <?php if (empty($incomingRequests)): ?>
                <p>Входящих заявок нет.</p>
            <?php else: ?>
                <?php foreach ($incomingRequests as $r): ?>
                    <div class="request-card">
                        <p><strong>Публикация:</strong> <?= htmlspecialchars($r['offer_title']) ?></p>
                        <p><strong>От:</strong> <?= htmlspecialchars($r['sender_name']) ?></p>
                        <p><strong>Сообщение:</strong> <?= nl2br(htmlspecialchars($r['message'])) ?></p>
                        <p>
                            <span class="request-status status-<?= htmlspecialchars($r['status']) ?>">
                                <?= htmlspecialchars(statusLabel($r['status'])) ?>
                            </span>
                            <span class="offer-meta"><?= htmlspecialchars($r['created_at']) ?></span>
                        </p>

                        <form method="POST" action="request_action.php" style="margin-top:10px;">
                            <input type="hidden" name="action" value="set_status">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <div class="form-group" style="margin-bottom:8px;">
                                <label for="status_<?= (int) $r['id'] ?>">Статус:</label>
                                <select name="new_status" id="status_<?= (int) $r['id'] ?>">
                                    <option value="pending"     <?= $r['status'] === 'pending' ? 'selected' : '' ?>>Ожидает</option>
                                    <option value="in_progress" <?= $r['status'] === 'in_progress' ? 'selected' : '' ?>>В работе</option>
                                    <option value="accepted"    <?= $r['status'] === 'accepted' ? 'selected' : '' ?>>Принята</option>
                                    <option value="rejected"    <?= $r['status'] === 'rejected' ? 'selected' : '' ?>>Отклонена</option>
                                    <option value="cancelled"   <?= $r['status'] === 'cancelled' ? 'selected' : '' ?>>Отменена</option>
                                </select>
                            </div>
                            <button type="submit" class="btn">Обновить статус</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="dashboard.php" class="btn" style="background-color: #64748b; margin-top: 10px;">На главную</a>

        <?php elseif ($page === 'requests_out'): ?>
            <h1 style="margin-bottom: 20px;">Исходящие заявки</h1>
            <?= $message ?>
            <?php if (empty($outgoingRequests)): ?>
                <p>Исходящих заявок нет.</p>
            <?php else: ?>
                <?php foreach ($outgoingRequests as $r): ?>
                    <div class="request-card">
                        <p><strong>Публикация:</strong> <?= htmlspecialchars($r['offer_title']) ?></p>
                        <p><strong>Кому:</strong> <?= htmlspecialchars($r['receiver_name']) ?></p>
                        <p><strong>Сообщение:</strong> <?= nl2br(htmlspecialchars($r['message'])) ?></p>
                        <p>
                            <span class="request-status status-<?= htmlspecialchars($r['status']) ?>">
                                <?= htmlspecialchars(statusLabel($r['status'])) ?>
                            </span>
                            <span class="offer-meta"><?= htmlspecialchars($r['created_at']) ?></span>
                        </p>

                        <form method="POST" action="request_action.php" onsubmit="return confirm('Отменить заявку?');" style="margin-top:8px;">
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <button type="submit" class="btn" style="background:#64748b;">Отменить</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="dashboard.php" class="btn" style="background-color: #64748b; margin-top: 10px;">На главную</a>

        <?php endif; ?>
    </div>
</body>
</html>