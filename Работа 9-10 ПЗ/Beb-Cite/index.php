<?php
// index.php
session_start();
require_once 'db.php';

$error = '';
$show_loading = false;

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Все поля обязательны для заполнения.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Введите корректный email.";
    } elseif (mb_strlen($password) < 6) {
        $error = "Пароль должен быть не менее 6 символов.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Этот email уже зарегистрирован.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $hash]);
                $show_loading = true;
            } catch (PDOException $e) {
                $error = "Ошибка при регистрации.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Колледж.Банк</title>
    <link rel="icon" type="image/png" href="vber.png">

    <?php if ($show_loading): ?>
        <meta http-equiv="refresh" content="3.5;url=login.php">
    <?php endif; ?>

    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if ($show_loading): ?>

        <div id="loading-overlay" style="display: flex;">
            <div class="gif-container">
                <img src="loading.gif" alt="Загрузка...">
            </div>
            <div class="loading-text">Успешная регистрация! Перенаправление...</div>
        </div>

    <?php else: ?>

        <div class="container">
            <h1>Колледж.Банк</h1>
            <h2>Регистрация</h2>

            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <div class="form-group">
                    <label for="name">Имя:</label>
                    <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Пароль:</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>

                <button type="submit" class="btn">Зарегистрироваться</button>
            </form>

            <p class="link-text">Уже есть аккаунт? <a href="login.php">Войти</a></p>
            <p class="link-text"><a href="catalog.php">Смотреть каталог без регистрации →</a></p>
            <p style="text-align: center; margin-top: 15px;">
                <a href="logout.php" style="color: #ef4444; font-size: 12px; text-decoration: none;">[Сбросить сессию / Выйти]</a>
            </p>
        </div>

    <?php endif; ?>
</body>
</html>