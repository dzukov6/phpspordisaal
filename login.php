<?php
require_once 'config.php';
require_once 'functions.php';

session_start();
$error = '';
$debug_info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Registreerimine
    if (isset($_POST['register'])) {
        $reg_email = cleanInput($_POST['reg_email'] ?? '');
        $reg_password = $_POST['reg_password'] ?? '';
        $reg_eesnimi = cleanInput($_POST['reg_eesnimi'] ?? '');
        $reg_perekonnanimi = cleanInput($_POST['reg_perekonnanimi'] ?? '');
        $reg_isikukood = trim($_POST['reg_isikukood'] ?? '');

        if (!filter_var($reg_email, FILTER_VALIDATE_EMAIL)) {
            $error = "E-posti aadress ei ole korrektne!";
        } elseif (!preg_match('/^\d{11}$/', $reg_isikukood)) {
            $error = "Isikukood peab koosnema täpselt 11 numbrist!";
        } else {
            $stmt = $conn->prepare("SELECT id FROM kasutajad WHERE email = ?");
            $stmt->bind_param("s", $reg_email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "Sellise e-postiga kasutaja on juba olemas!";
            } else {
                $hashed_password = password_hash($reg_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO kasutajad (email, parool, eesnimi, perekonnanimi, isikukood, on_tootaja) VALUES (?, ?, ?, ?, ?, 0)");
                $stmt->bind_param("sssss", $reg_email, $hashed_password, $reg_eesnimi, $reg_perekonnanimi, $reg_isikukood);
                if ($stmt->execute()) {
                    $debug_info .= "<p class='text-success'>Registreerimine õnnestus!</p>";
                } else {
                    $error = "Registreerimisel tekkis viga!";
                }
            }
        }
    } else {
        // Sisselogimine
        $email = cleanInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, parool, on_tootaja, CONCAT(eesnimi, ' ', perekonnanimi) as nimi FROM kasutajad WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['parool'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['is_admin'] = $user['on_tootaja'];
                $_SESSION['user_name'] = $user['nimi'];
                header("Location: index.php");
                exit();
            } else {
                $error = "Vale parool!";
            }
        } else {
            $error = "Vale e-posti aadress!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="UTF-8">
    <title>Logi sisse või registreeru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #6dd5ed, #2193b0); 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 0 25px rgba(0,0,0,0.2);
            padding: 30px;
            background-color: #ffffff;
            max-width: 900px;
            width: 100%;
        }
        h2, h4 { color: #333; }
        .btn-primary { background-color: #0077cc; border-color: #005fa3; }
        .btn-success { background-color: #28a745; border-color: #218838; }
    </style>
</head>
<body>
<div class="card">
    <div class="row">
        <!-- Login vorm -->
        <div class="col-md-6 mb-4">
            <h2 class="text-center mb-4">Sisselogimine</h2>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            <?php if ($debug_info): ?>
                <div class="alert alert-success"><?= $debug_info ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">E-post</label>
                    <input type="email" class="form-control form-control-lg" name="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Parool</label>
                    <input type="password" class="form-control form-control-lg" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">Logi sisse</button>
            </form>
        </div>
        <!-- Registreerimise vorm -->
        <div class="col-md-6 mb-4">
            <h4 class="text-center mb-4">Registreeri uus kasutaja</h4>
            <form method="post">
                <input type="hidden" name="register" value="1">
                <div class="mb-2">
                    <label class="form-label">Eesnimi</label>
                    <input type="text" name="reg_eesnimi" class="form-control form-control-lg" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Perekonnanimi</label>
                    <input type="text" name="reg_perekonnanimi" class="form-control form-control-lg" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">E-post</label>
                    <input type="email" name="reg_email" class="form-control form-control-lg" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Parool</label>
                    <input type="password" name="reg_password" class="form-control form-control-lg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Isikukood</label>
                    <input type="text" name="reg_isikukood" class="form-control form-control-lg" required pattern="\d{11}" maxlength="11">
                </div>
                <button type="submit" class="btn btn-success btn-lg w-100">Registreeri</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
