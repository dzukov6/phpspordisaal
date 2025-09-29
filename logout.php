<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION = [];
session_destroy();
setcookie('remember_me', '', time() - 3600, '/', '', true, true);
header("Location: login.php");
exit();
?>
