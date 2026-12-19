<?php
// login.php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$show_loading = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Введите email и пароль.";
    } else {
        $stmt = $pdo->prepare("SELECT id, name, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $show_loading = true;
        } else {
            $error = "Неверный email или пароль.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - Колледж.Банк</title>
    <link rel="icon" type="image/png" href="vber.png">

    <?php if ($show_loading): ?>
        <meta http-equiv="refresh" content="3.5;url=dashboard.php">
    <?php endif; ?>

    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if ($show_loading): ?>

        <div id="loading-overlay" style="display: flex;">
            <div class="gif-container">
                <img src="loading.gif" alt="Загрузка...">
            </div>
            <div class="loading-text">Успешный вход! Загрузка кабинета...</div>
        </div>

    <?php else: ?>

        <div class="container">
            <h1>Колледж.Банк</h1>
            <h2>Вход в систему</h2>

            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Пароль:</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn">Войти</button>
            </form>

            <p class="link-text">Нет аккаунта? <a href="index.php">Зарегистрироваться</a></p>
            <p class="link-text"><a href="catalog.php">Смотреть каталог без регистрации →</a></p>
        </div>

    <?php endif; ?>
</body>
</html>