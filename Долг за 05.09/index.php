<?php
// Исходные данные
$fullName  = "Иванов Иван Иванович";
$age       = 20;
$group     = "ИС-21";
$specialty = "Информационные системы и программирование";

// Оценки
$grade1 = 5;
$grade2 = 4;
$grade3 = 4;

// Средний балл
$average = ($grade1 + $grade2 + $grade3) / 3;

// Статус
if ($average >= 4.5) {
    $status = "Отличный результат";
    $color  = "green";
} elseif ($average >= 3.5) {
    $status = "Хороший результат";
    $color  = "darkgreen";
} elseif ($average >= 3.0) {
    $status = "Удовлетворительно";
    $color  = "orange";
} else {
    $status = "Нужно улучшить";
    $color  = "red";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Результат студента</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; padding: 30px; }
        .card { background: #fff; max-width: 500px; margin: 0 auto; padding: 25px 30px;
                border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { text-align: center; font-size: 22px; }
        p { margin: 8px 0; font-size: 16px; }
        .status { margin-top: 18px; padding: 12px; text-align: center;
                  font-weight: bold; font-size: 18px; border-radius: 8px; color: #fff; }
    </style>
</head>
<body>
<div class="card">
    <h1>Результат студента</h1>
    <p><strong>ФИО:</strong> <?php echo $fullName; ?></p>
    <p><strong>Возраст:</strong> <?php echo $age; ?> лет</p>
    <p><strong>Группа:</strong> <?php echo $group; ?></p>
    <p><strong>Специальность:</strong> <?php echo $specialty; ?></p>
    <p><strong>Оценки:</strong> <?php echo $grade1 . ", " . $grade2 . ", " . $grade3; ?></p>
    <p><strong>Средний балл:</strong> <?php echo number_format($average, 2, '.', ''); ?></p>
    <div class="status" style="background: <?php echo $color; ?>;">
        Итоговый статус: <?php echo $status; ?>
    </div>
</div>
</body>
</html>