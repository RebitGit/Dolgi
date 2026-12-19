<?php
// mvc/app/Models/OfferModel.php
declare(strict_types=1);

class OfferModel
{
    public function __construct(private PDO $pdo) {}

    public function getActive(): array
    {
        $sql = "SELECT o.id, o.title, o.description, o.type, o.category,
                       o.image, o.created_at, u.name AS author
                FROM offers o
                JOIN users u ON u.id = o.user_id
                WHERE o.status = ?
                ORDER BY o.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['active']);

        return $stmt->fetchAll();
    }
}