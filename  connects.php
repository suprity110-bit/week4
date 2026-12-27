<?php
// connect.php

require_once __DIR__ . '/config.php';

$pdoSettings = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $database = new PDO($dsn, $user, $pass, $pdoSettings);

    // Keep the same variable name for use in other PHP files
    $pdo = $database;

} catch (PDOException $error) {
    error_log($error->getMessage());
    exit('Something went wrong. Please try again.');
}