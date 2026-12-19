<?php
// mvc/public/index.php — единая точка входа MVC
declare(strict_types=1);

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../app/Models/OfferModel.php';
require __DIR__ . '/../app/Controllers/OfferController.php';

$pdo = getPdo();
$model = new OfferModel($pdo);
$controller = new OfferController($model);
$controller->index();