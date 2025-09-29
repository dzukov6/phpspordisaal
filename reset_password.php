<?php
require_once 'config.php';

$email = 'admin@spordisaal.ee';
$new_password = 'admin123'; // uus parool
$hashed = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE kasutajad SET parool = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed, $email);

if ($stmt->execute()) {
    echo "Parool uuendatud. Proovi nüüd logida sisse: email = $email, parool = $new_password";
} else {
    echo "Viga parooli uuendamisel: " . $stmt->error;
}
$stmt->close();
$conn->close();
