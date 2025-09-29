<?php
require_once 'config.php';
require_once 'functions.php';

if (!checkLoggedIn()) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['treening_id'])) {
    $treening_id = intval($_POST['treening_id']);
    $kasutaja_id = $_SESSION['user_id'];
    
    $result = registerToTreening($kasutaja_id, $treening_id);
    
    // Suuname tagasi avalehele koos teatega
    header("Location: index.php?message=" . urlencode($result));
    exit();
}

header("Location: index.php");
exit();
?>