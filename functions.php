<?php
require_once 'config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cleanInput($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function authenticateUser($email, $password) {
    global $conn;
    $email = cleanInput($email);
    $stmt = $conn->prepare("SELECT id, parool, on_tootaja, CONCAT(eesnimi, ' ', perekonnanimi) as nimi FROM kasutajad WHERE email = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['parool'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['is_admin'] = $user['on_tootaja'];
            $_SESSION['user_name'] = $user['nimi'];

            if (isset($_POST['remember'])) {
                $cookie_value = $user['id'] . ':' . bin2hex(random_bytes(16));
                $hashed_token = hash('sha256', $cookie_value);
                setcookie('remember_me', $cookie_value, [
                    'expires' => time() + 14400,
                    'path' => '/',
                    'secure' => true,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }

            return true;
        }
    }
    return false;
}

function checkLoggedIn() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (isset($_SESSION['user_id'])) {
        return true;
    }

    if (isset($_COOKIE['remember_me'])) {
        list($user_id, $token) = explode(':', $_COOKIE['remember_me']);
        global $conn;
        $stmt = $conn->prepare("SELECT parool, on_tootaja, CONCAT(eesnimi, ' ', perekonnanimi) as nimi FROM kasutajad WHERE id = ?");
        if (!$stmt) {
            error_log("SQL error: " . $conn->error);
            return false;
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['is_admin'] = $user['on_tootaja'];
            $_SESSION['user_name'] = $user['nimi'];
            return true;
        }
    }

    return false;
}

function validateIsikukood($isikukood) {
    return (strlen($isikukood) == 11 && ctype_digit($isikukood));
}

function getTreeningud($kasutaja_id = null) {
    global $conn;

    if ($kasutaja_id !== null) {
        $query = "SELECT 
                    t.*,
                    (SELECT COUNT(*) FROM registreeringud WHERE treening_id = t.id) as registreerunuid,
                    (t.max_osalejaid - (SELECT COUNT(*) FROM registreeringud WHERE treening_id = t.id)) as vabu_kohti,
                    (SELECT COUNT(*) FROM registreeringud WHERE treening_id = t.id AND kasutaja_id = ?) > 0 as kasutaja_registreerunud
                  FROM treeningud t
                  WHERE t.kuupaev >= CURDATE()
                  ORDER BY t.kuupaev, t.kellaaeg";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("SQL error (kasutaja_id): " . $conn->error);
            return false;
        }
        $stmt->bind_param("i", $kasutaja_id);
        $stmt->execute();
        return $stmt->get_result();
    } else {
        $query = "SELECT 
                    t.*,
                    (SELECT COUNT(*) FROM registreeringud WHERE treening_id = t.id) as registreerunuid,
                    (t.max_osalejaid - (SELECT COUNT(*) FROM registreeringud WHERE treening_id = t.id)) as vabu_kohti,
                    0 as kasutaja_registreerunud
                  FROM treeningud t
                  WHERE t.kuupaev >= CURDATE()
                  ORDER BY t.kuupaev, t.kellaaeg";

        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("SQL error (anonüümne): " . $conn->error);
            return false;
        }
        $stmt->execute();
        return $stmt->get_result();
    }
}

// ADMIN FUNKTSIOONID
function getRegistreeringud() {
    global $conn;
    $sql = "SELECT r.id AS registreering_id, 
                   k.eesnimi, 
                   k.perekonnanimi, 
                   t.nimetus, 
                   t.kuupaev 
            FROM registreeringud r
            JOIN kasutajad k ON r.kasutaja_id = k.id
            JOIN treeningud t ON r.treening_id = t.id";
    $result = $conn->query($sql);
    return $result;
}

function getAllUsers() {
    global $conn;
    $sql = "SELECT * FROM kasutajad";
    $result = $conn->query($sql);
    return $result;
}

function addTreening($nimetus, $kuupaev, $kellaaeg, $kestus, $max_osalejaid) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO treeningud (nimetus, kuupaev, kellaaeg, kestus, max_osalejaid) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("sssii", $nimetus, $kuupaev, $kellaaeg, $kestus, $max_osalejaid);
    return $stmt->execute();
}

function updateTreening($id, $max_osalejaid) {
    global $conn;
    $stmt = $conn->prepare("UPDATE treeningud SET max_osalejaid = ? WHERE id = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ii", $max_osalejaid, $id);
    return $stmt->execute();
}

function createUser($eesnimi, $perekonnanimi, $isikukood, $email, $parool, $on_tootaja) {
    global $conn;
    // Kontrollime, kas kasutaja on juba olemas
    $check_sql = "SELECT id FROM kasutajad WHERE email = ? OR isikukood = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ss", $email, $isikukood);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        return "Kasutaja selle e-postiga või isikukoodiga on juba olemas!";
    }
    
    // Krüpteerime parooli
    $hashed_password = hashPassword($parool);
    
    $insert_sql = "INSERT INTO kasutajad (eesnimi, perekonnanimi, isikukood, email, parool, on_tootaja) VALUES (?, ?, ?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("sssssi", $eesnimi, $perekonnanimi, $isikukood, $email, $hashed_password, $on_tootaja);
    
    if ($insert_stmt->execute()) {
        return "Kasutaja loodud edukalt!";
    } else {
        return "Viga kasutaja loomisel: " . $conn->error;
    }
}

function deleteRegistration($registreering_id) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM registreeringud WHERE id = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("i", $registreering_id);
    return $stmt->execute();
}

function deleteUser($user_id) {
    global $conn;
    // Kustutame kõigepealt kasutaja registreeringud
    $stmt1 = $conn->prepare("DELETE FROM registreeringud WHERE kasutaja_id = ?");
    $stmt1->bind_param("i", $user_id);
    $stmt1->execute();
    
    // Seejärel kasutaja ise
    $stmt2 = $conn->prepare("DELETE FROM kasutajad WHERE id = ?");
    $stmt2->bind_param("i", $user_id);
    return $stmt2->execute();
}

function registerToTreening($kasutaja_id, $treening_id) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO registreeringud (kasutaja_id, treening_id) VALUES (?, ?)");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ii", $kasutaja_id, $treening_id);
    return $stmt->execute();
}

function cancelRegistration($kasutaja_id, $treening_id) {
    global $conn;
    $stmt = $conn->prepare("DELETE FROM registreeringud WHERE kasutaja_id = ? AND treening_id = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ii", $kasutaja_id, $treening_id);
    return $stmt->execute();
}

function getKasutajaAndmed($kasutaja_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM kasutajad WHERE id = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("i", $kasutaja_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function uuendaKasutaja($kasutaja_id, $eesnimi, $perekonnanimi, $email, $isikukood) {
    global $conn;
    $stmt = $conn->prepare("UPDATE kasutajad SET eesnimi = ?, perekonnanimi = ?, email = ?, isikukood = ? WHERE id = ?");
    if (!$stmt) {
        error_log("SQL error: " . $conn->error);
        return false;
    }
    $stmt->bind_param("ssssi", $eesnimi, $perekonnanimi, $email, $isikukood, $kasutaja_id);
    return $stmt->execute();
}