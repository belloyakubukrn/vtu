<?php
/**
 * Database configuration — copy to database.php and update for your host.
 */
$host     = 'localhost';
$user     = 'your_db_user';
$password = 'your_db_password';
$database = 'your_db_name';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die('Database Connection Failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
