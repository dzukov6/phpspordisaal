<?php
// session_start();

// Andmebaasi seaded
define('DB_HOST', 'localhost');
define('DB_USER', 'danielzukov');
define('DB_PASS', 'admin123');
define('DB_NAME', 'danielzukov');

// Loome ühenduse
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Kontrollime ühendust
if ($conn->connect_error) {
    die("Ühenduse viga: " . $conn->connect_error);
}

// Veateadete kuvamine arendusrežiimis
error_reporting(E_ALL);
ini_set('display_errors', 1);
