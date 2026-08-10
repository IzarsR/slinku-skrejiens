<?php
require_once __DIR__ . '/../includes/kludas.php';

$host = 'localhost';
$dbname = 'slinku_skrejiens';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    paraditKludasLapu('Datubāzes savienojuma kļūda: ' . $e->getMessage());
}

return $pdo;