<?php
// loading.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Загрузка - Колледж.Банк</title>
    <link rel="icon" type="image/png" href="vber.png">
    <meta http-equiv="refresh" content="3.5;url=dashboard.php">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div id="loading-overlay" style="display: flex;">
        <div class="gif-container">
            <div class="tenor-gif-embed" data-postid="8426829613583318199" data-share-method="host" data-aspect-ratio="1.76596" data-width="100%">
                <a href="https://tenor.com/view/musor-drop-cs2-csgo-cs-counter-strike-gif-8426829613583318199">Musor Drop Cs2 GIF</a> from <a href="https://tenor.com/search/musor+drop-gifs">Musor Drop GIFs</a>
            </div>
        </div>
        <div class="loading-text">Успешный вход! Загрузка кабинета...</div>
    </div>

    <script type="text/javascript" async src="https://tenor.com/embed.js"></script>
</body>
</html>