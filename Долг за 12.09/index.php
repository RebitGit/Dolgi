<?php
// Подключение к SQLite (файл базы создастся рядом)
$pdo = new PDO('sqlite:' . __DIR__ . '/school.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Создаём таблицы при первом запуске
$pdo->exec("CREATE TABLE IF NOT EXISTS groups (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    group_id INTEGER,
    FOREIGN KEY (group_id) REFERENCES groups(id)
)");

// Заполняем, если пусто
if ($pdo->query("SELECT COUNT(*) FROM groups")->fetchColumn() == 0) {
    $pdo->exec("INSERT INTO groups (name) VALUES ('ИС-41'), ('ИС-42')");
    $pdo->exec("INSERT INTO students (name, group_id) VALUES
        ('Иванов Иван', 1),
        ('Петров Пётр', 2),
        ('Сидоров Сергей', 1)");
}

// Выборка с JOIN
$students = $pdo->query("
    SELECT s.id, s.name, g.name AS group_name
    FROM students s
    JOIN groups g ON s.group_id = g.id
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Студенты из БД</title>
    <style>
        body { font-family: Arial; background: #f4f6f8; padding: 30px; }
        table { border-collapse: collapse; width: 600px; margin: 0 auto; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #007bff; color: #fff; }
    </style>
</head>
<body>
<table>
    <tr><th>ID</th><th>ФИО</th><th>Группа</th></tr>
    <?php foreach ($students as $s): ?>
    <tr>
        <td><?php echo $s['id']; ?></td>
        <td><?php echo $s['name']; ?></td>
        <td><?php echo $s['group_name']; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
</body>
</html>