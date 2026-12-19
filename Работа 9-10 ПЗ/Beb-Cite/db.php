<?php
// db.php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$db_file = __DIR__ . '/college_bank.sqlite';

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        bio TEXT DEFAULT '',
        skills TEXT DEFAULT '',
        avatar TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);

    $sqlOffers = "CREATE TABLE IF NOT EXISTS offers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        description TEXT NOT NULL,
        type TEXT DEFAULT 'help',
        category TEXT DEFAULT 'other',
        status TEXT DEFAULT 'active',
        image TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sqlOffers);

    $sqlRequests = "CREATE TABLE IF NOT EXISTS requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        offer_id INTEGER NOT NULL,
        sender_id INTEGER NOT NULL,
        receiver_id INTEGER NOT NULL,
        message TEXT DEFAULT '',
        status TEXT NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE (offer_id, sender_id)
    )";
    $pdo->exec($sqlRequests);

    $offerCols = $pdo->query("PRAGMA table_info(offers)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('image', $offerCols))    $pdo->exec("ALTER TABLE offers ADD COLUMN image TEXT DEFAULT NULL");
    if (!in_array('type', $offerCols))     $pdo->exec("ALTER TABLE offers ADD COLUMN type TEXT DEFAULT 'help'");
    if (!in_array('category', $offerCols)) $pdo->exec("ALTER TABLE offers ADD COLUMN category TEXT DEFAULT 'other'");
    if (!in_array('status', $offerCols))   $pdo->exec("ALTER TABLE offers ADD COLUMN status TEXT DEFAULT 'active'");

    $reqCols = $pdo->query("PRAGMA table_info(requests)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('updated_at', $reqCols)) {
        $pdo->exec("ALTER TABLE requests ADD COLUMN updated_at DATETIME DEFAULT NULL");
    }

    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('bio', $columns))    $pdo->exec("ALTER TABLE users ADD COLUMN bio TEXT DEFAULT ''");
    if (!in_array('skills', $columns)) $pdo->exec("ALTER TABLE users ADD COLUMN skills TEXT DEFAULT ''");
    if (!in_array('avatar', $columns)) $pdo->exec("ALTER TABLE users ADD COLUMN avatar TEXT DEFAULT NULL");

    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_offers_user     ON offers(user_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_offers_status   ON offers(status)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_offers_created  ON offers(created_at)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_requests_receiver ON requests(receiver_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_requests_sender   ON requests(sender_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_requests_offer    ON requests(offer_id)");

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Произошла ошибка. Попробуйте позже.");
}
?>