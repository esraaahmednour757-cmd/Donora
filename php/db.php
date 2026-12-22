<!-- connection db  -->
<?php
$config = require __DIR__ . '/config.php';
$port = $config['port'] ?? 3306;
try {
    $pdo = new PDO(
        "mysql:host={$config['host']};port={$port};dbname={$config['dbname']};charset=utf8mb4",
        $config['user'],
        $config['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed.');
}