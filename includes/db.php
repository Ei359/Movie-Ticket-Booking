<?php

$host = 'localhost';
$dbname = 'movie_booking_etk';
$username = 'root';
$password = 'root';
$port = '8889';

try {

    $pdo = new \PDO(
        "mysql:host=$host;dbname=$dbname;port=$port;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        \PDO::ATTR_ERRMODE,
        \PDO::ERRMODE_EXCEPTION
    );

} catch (\PDOException $e) {

    error_log(
        $e->getMessage()
    );

    die(
        'Unable to connect to the database.'
    );
}

?>