<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'functions.php';

// Alustame sessiooni
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kontrollime, kas kasutaja on admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: index.php");
    exit();
}

// Teated
$message = '';

// Uue treeningu lisamine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_treening'])) {
    $nimetus = cleanInput($_POST['nimetus']);
    $kuupaev = cleanInput($_POST['kuupaev']);
    $kellaaeg = cleanInput($_POST['kellaaeg']);
    $kestus = cleanInput($_POST['kestus']);
    $max_osalejaid = cleanInput($_POST['max_osalejaid']);
    $message = addTreening($nimetus, $kuupaev, $kellaaeg, $kestus, $max_osalejaid) ? 
        "Treening lisatud edukalt!" : "Viga treeningu lisamisel!";
}

// Osalejate arvu muutmine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_treening'])) {
    $id = cleanInput($_POST['id']);
    $max_osalejaid = cleanInput($_POST['max_osalejaid']);
    $message = updateTreening($id, $max_osalejaid) ? 
        "Treeningu andmed uuendatud!" : "Viga treeningu uuendamisel!";
}

// Uue kasutaja lisamine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $eesnimi = cleanInput($_POST['eesnimi']);
    $perekonnanimi = cleanInput($_POST['perekonnanimi']);
    $isikukood = cleanInput($_POST['isikukood']);
    $email = cleanInput($_POST['email']);
    $parool = $_POST['parool'];
    $on_tootaja = isset($_POST['on_tootaja']) ? 1 : 0;
    $message = createUser($eesnimi, $perekonnanimi, $isikukood, $email, $parool, $on_tootaja);
}

// Registreeringu kustutamine
if (isset($_GET['delete_registration'])) {
    $registreering_id = cleanInput($_GET['delete_registration']);
    $message = deleteRegistration($registreering_id) ? "Registreering kustutatud!" : "Viga registreeringu kustutamisel!";
}

// Kasutaja kustutamine
if (isset($_GET['delete_user'])) {
    $user_id = cleanInput($_GET['delete_user']);
    $message = deleteUser($user_id) ? "Kasutaja kustutatud!" : "Viga kasutaja kustutamisel!";
}

// Laadime andmed
$treeningud = getTreeningud();
$registreeringud = getRegistreeringud();
$users = getAllUsers();
?>
<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administraatori Leht - Spordisaal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border-radius: 12px; margin-bottom: 30px; }
        .btn-add { background-color: #0077cc; color: #fff; }
        .btn-update { background-color: #28a745; color: #fff; }
        .btn-danger-admin { background-color: #dc3545; color: #fff; }
        .stat-card { padding: 20px; border-radius: 10px; color: #fff; text-align: center; margin-bottom: 20px; }
        .stat-card i { font-size: 2rem; display: block; margin-bottom: 10px; }
        .treenings { background: #0077cc; }
        .users { background: #28a745; }
        .registrations { background: #ffc107; color: #000; }
        footer { margin-top: 50px; }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-cogs me-2"></i>Administraatori Leht</h1>
        <div>
            <span class="me-3"><i class="fas fa-user me-2"></i><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="index.php" class="btn btn-light me-2"><i class="fas fa-home me-1"></i>Avaleht</a>
            <a href="logout.php" class="btn btn-outline-dark"><i class="fas fa-sign-out-alt me-1"></i>Logi välja</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <!-- Statistika -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card treenings">
                <i class="fas fa-dumbbell"></i>
                <h3><?= $treeningud->num_rows ?></h3>
                <p>Aktiivseid treeninguid</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card users">
                <i class="fas fa-users"></i>
                <h3><?= $users->num_rows ?></h3>
                <p>Registreeritud kasutajad</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card registrations">
                <i class="fas fa-clipboard-list"></i>
                <h3><?= $registreeringud->num_rows ?></h3>
                <p>Registreeringuid kokku</p>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Treeningu lisamine -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="fas fa-plus-circle me-2"></i>Lisa uus treening</div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Treeningu nimetus</label>
                            <input type="text" class="form-control" name="nimetus" required>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Kuupäev</label>
                                <input type="date" class="form-control" name="kuupaev" required min="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kellaaeg</label>
                                <input type="time" class="form-control" name="kellaaeg" required>
                            </div>
                        </div>
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label class="form-label">Kestus (min)</label>
                                <input type="number" class="form-control" name="kestus" min="15" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maksimaalne osalejate arv</label>
                                <input type="number" class="form-control" name="max_osalejaid" min="1" required>
                            </div>
                        </div>
                        <button type="submit" name="add_treening" class="btn btn-add mt-3 w-100">
                            <i class="fas fa-save me-1"></i>Lisa treening
                        </button>
                    </form>
                </div>
            </div>

            <!-- Uue kasutaja lisamine -->
            <div class="card mt-4">
                <div class="card-header"><i class="fas fa-user-plus me-2"></i>Lisa uus kasutaja</div>
                <div class="card-body">
                    <form method="post">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Eesnimi</label>
                                <input type="text" class="form-control" name="eesnimi" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Perekonnanimi</label>
                                <input type="text" class="form-control" name="perekonnanimi" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Isikukood</label>
                                <input type="text" class="form-control" name="isikukood" pattern="\d{11}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">E-post</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Parool</label>
                                <input type="password" class="form-control" name="parool" minlength="8" required>
                            </div>
                            <div class="col-md-6 d-flex align-items-center">
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="on_tootaja" id="on_tootaja">
                                    <label class="form-check-label" for="on_tootaja">Administraator</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="add_user" class="btn btn-add mt-3 w-100">
                            <i class="fas fa-save me-1"></i>Loo kasutaja
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Treeningud, kasutajad ja registreeringud tabelid -->
        <div class="col-lg-6">
            <!-- Treeningud -->
            <div class="card mb-4">
                <div class="card-header"><i class="fas fa-list me-2"></i>Olemasolevad treeningud</div>
                <div class="card-body table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nimetus</th>
                                <th>Kuupäev</th>
                                <th>Kellaaeg</th>
                                <th>Maksimaalne</th>
                                <th>Toimingud</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($t = $treeningud->fetch_assoc()): ?>
                            <tr>
                                <td><?= $t['id'] ?></td>
                                <td><?= htmlspecialchars($t['nimetus']) ?></td>
                                <td><?= $t['kuupaev'] ?></td>
                                <td><?= substr($t['kellaaeg'],0,5) ?></td>
                                <td>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <input type="number" name="max_osalejaid" value="<?= $t['max_osalejaid'] ?>" min="<?= max(1,$t['registreerunuid']) ?>" class="form-control form-control-sm d-inline" style="width:80px;">
                                </td>
                                <td>
                                        <button type="submit" name="update_treening" class="btn btn-update btn-sm"><i class="fas fa-sync me-1"></i>Uuenda</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kasutajad -->
            <div class="card mb-4">
                <div class="card-header"><i class="fas fa-users me-2"></i>Kõik kasutajad</div>
                <div class="card-body table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nimi</th>
                                <th>E-post</th>
                                <th>Roll</th>
                                <th>Toimingud</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['eesnimi'].' '.$u['perekonnanimi']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="badge <?= $u['on_tootaja']?'bg-danger':'bg-primary' ?>"><?= $u['on_tootaja']?'Admin':'Kasutaja' ?></span>
                                </td>
                                <td>
                                    <a href="admin.php?delete_user=<?= $u['id'] ?>" class="btn btn-danger-admin btn-sm" onclick="return confirm('Kustutada kasutaja?')"><i class="fas fa-trash me-1"></i>Kustuta</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Registreeringud -->
            <div class="card">
                <div class="card-header"><i class="fas fa-clipboard-list me-2"></i>Kõik registreeringud</div>
                <div class="card-body table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Reg ID</th>
                                <th>Kasutaja</th>
                                <th>Treening</th>
                                <th>Kuupäev</th>
                                <th>Toimingud</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($r=$registreeringud->fetch_assoc()): ?>
                            <tr>
                                <td><?= $r['registreering_id'] ?></td>
                                <td><?= htmlspecialchars($r['eesnimi'].' '.$r['perekonnanimi']) ?></td>
                                <td><?= htmlspecialchars($r['nimetus']) ?></td>
                                <td><?= htmlspecialchars($r['kuupaev']) ?></td>
                                <td>
                                    <a href="admin.php?delete_registration=<?= $r['registreering_id'] ?>" class="btn btn-danger-admin btn-sm" onclick="return confirm('Kustutada registreering?')"><i class="fas fa-trash me-1"></i>Kustuta</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
<footer class="bg-light py-4 text-center">
    <p class="mb-1">Spordisaali Administraatori Leht</p>
    <p class="text-muted small mb-0">&copy; <?= date('Y') ?> Kõik õigused kaitstud</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
