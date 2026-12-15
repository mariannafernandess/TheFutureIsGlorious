<?php

require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    $pdo->exec($sql);

    $pdo = databaseConnection();
    $pdo->exec(
        'ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) DEFAULT NULL'
    );
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    if ($count === 0) {
        $password = password_hash('demo123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute(['Maria', 'maria', 'maria@example.com', $password]);
        $userId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO vision_boards (user_id, title, board_type) VALUES (?, ?, ?)'
        )->execute([$userId, 'New Beginnings', 'free']);

        $pdo->prepare(
            'INSERT INTO wishlist_collections (user_id, name) VALUES (?, ?)'
        )->execute([$userId, 'Fashion Wishlist']);

        $collectionId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            'INSERT INTO wishlist_products (user_id, collection_id, name, store, acquired)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$userId, $collectionId, 'Summer dress', 'SHEIN', 0]);

        $goals = [
            ['Build my portfolio', 1],
            ['Learn Italian', 0],
            ['Read 12 books', 1],
            ['Get my driver license', 0],
        ];

        $goalStmt = $pdo->prepare(
            'INSERT INTO goals (user_id, title, completed, completed_at)
             VALUES (?, ?, ?, ?)'
        );

        foreach ($goals as [$title, $completed]) {
            $goalStmt->execute([
                $userId,
                $title,
                $completed,
                $completed ? date('Y-m-d H:i:s') : null,
            ]);
        }
    }

    echo 'Database configured. Demo login: maria / demo123';
} catch (Throwable $error) {
    http_response_code(500);
    echo 'Database setup failed: ' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
}
