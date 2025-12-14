<?php
$host = 'localhost';
$db   = 'mapy_project';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
    $pdo->exec("USE `$db`");
    
    // Create tables
    $sql = file_get_contents(__DIR__ . '/setup.sql');
    $pdo->exec($sql);

    // Migration for existing tables (if they were created before users table)
    try {
        $pdo->exec("ALTER TABLE places ADD COLUMN user_id INT");
        $pdo->exec("ALTER TABLE places ADD CONSTRAINT fk_places_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL");
    } catch (Exception $e) { /* Column likely exists */ }

    try {
        $pdo->exec("ALTER TABLE ratings ADD COLUMN user_id INT");
        $pdo->exec("ALTER TABLE ratings ADD CONSTRAINT fk_ratings_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL");
        $pdo->exec("ALTER TABLE ratings ADD CONSTRAINT unique_user_rating UNIQUE (place_id, user_id)");
    } catch (Exception $e) { /* Column likely exists */ }

} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>
