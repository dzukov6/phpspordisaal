<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

// Kontrollime, kas kasutaja on sisse logitud
if (!checkLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Laadime kasutajale sobivad treeningud
$treeningud = getTreeningud($_SESSION['user_id']);

// Kui on teade, kuvame
$message = '';
if (isset($_GET['message'])) {
    $message = urldecode($_GET['message']);
}
?>
<!DOCTYPE html>
<html lang="et">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spordisaali Treeningud</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .card {
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        .card-header {
            font-weight: 600;
            padding: 15px 20px;
        }
        .card-body {
            padding: 20px;
        }
        .card-footer {
            background-color: rgba(0, 0, 0, 0.03);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            padding: 15px 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            border: none;
            padding: 8px 16px;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #0b5ed7, #094dbd);
        }
        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            padding: 8px 16px;
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333, #bd2130);
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .welcome-container {
            background: linear-gradient(rgba(13, 110, 253, 0.1), rgba(13, 110, 253, 0.05));
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .training-icon {
            font-size: 2rem;
            color: #0d6efd;
            margin-bottom: 10px;
        }
        @media (max-width: 768px) {
            .card {
                margin-bottom: 15px;
            }
            .btn {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigatsioon -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-dumbbell me-2"></i>Spordisaal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-calendar-alt me-1"></i>Treeningud
                        </a>
                    </li>
                    <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <i class="fas fa-cog me-1"></i>Halda
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="nav-link">
                            <i class="fas fa-user me-1"></i>
                            <?= htmlspecialchars($_SESSION['user_name'] ?? 'Kasutaja') ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logi välja
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <!-- Tervitus ja teade -->
        <div class="welcome-container text-center">
            <h2 class="mb-3">Tere tulemast, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Kasutaja') ?>!</h2>
            <p class="lead mb-0">Registreeri end tulevastele treeningutele ja paranda oma vormi!</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?= strpos($message, 'õnnestus') !== false ? 'alert-success' : 'alert-danger' ?> alert-dismissible fade show d-flex align-items-center">
                <i class="fas <?= strpos($message, 'õnnestus') !== false ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                <div><?= htmlspecialchars($message) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <h3 class="mb-4">
            <i class="fas fa-calendar-check me-2"></i>Tulevased treeningud
        </h3>

        <div class="row">
            <?php if ($treeningud && $treeningud->num_rows > 0): ?>
                <?php while ($treening = $treeningud->fetch_assoc()): 
                    $vabu_kohti = $treening['vabu_kohti'];
                    $kasutaja_registreerunud = $treening['kasutaja_registreerunud'];

                    $ikoon = 'fa-running';
                    if (stripos($treening['nimetus'], 'jooga') !== false) $ikoon = 'fa-spa';
                    elseif (stripos($treening['nimetus'], 'jõu') !== false) $ikoon = 'fa-dumbbell';
                    elseif (stripos($treening['nimetus'], 'kardio') !== false) $ikoon = 'fa-heartbeat';
                    elseif (stripos($treening['nimetus'], 'pilates') !== false) $ikoon = 'fa-leaf';
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas <?= $ikoon ?> me-2"></i>
                                <?= htmlspecialchars($treening['nimetus']) ?>
                            </div>
                            <span class="status-badge <?= $vabu_kohti > 0 ? 'bg-success' : 'bg-danger' ?>">
                                <?= $vabu_kohti > 0 ? "{$vabu_kohti} vaba" : 'Täis' ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-calendar-day text-primary me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <div class="text-muted small">Kuupäev</div>
                                    <div><?= htmlspecialchars($treening['kuupaev']) ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-clock text-primary me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <div class="text-muted small">Kellaaeg</div>
                                    <div><?= htmlspecialchars(substr($treening['kellaaeg'], 0, 5)) ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-stopwatch text-primary me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <div class="text-muted small">Kestus</div>
                                    <div><?= htmlspecialchars($treening['kestus']) ?> minutit</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="fas fa-users text-primary me-3" style="font-size: 1.5rem;"></i>
                                <div>
                                    <div class="text-muted small">Osalejaid</div>
                                    <div><?= htmlspecialchars($treening['registreerunuid']) ?>/<?= htmlspecialchars($treening['max_osalejaid']) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white">
                            <?php if ($kasutaja_registreerunud): ?>
                                <form action="cancel.php" method="post" class="d-grid">
                                    <input type="hidden" name="treening_id" value="<?= $treening['id'] ?>">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="fas fa-times-circle me-1"></i>Tühista registreering
                                    </button>
                                </form>
                            <?php elseif ($vabu_kohti > 0): ?>
                                <form action="register.php" method="post" class="d-grid">
                                    <input type="hidden" name="treening_id" value="<?= $treening['id'] ?>">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check-circle me-1"></i>Registreeru
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-secondary w-100" disabled>
                                    <i class="fas fa-ban me-1"></i>Registreerimine pole võimalik
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center py-4">
                        <i class="fas fa-calendar-times fa-3x mb-3 text-info"></i>
                        <h4>Hetkel pole ühtegi tulevast treeningut</h4>
                        <p class="mb-0">Uued treeningud lisatakse peatselt, palume jälgida värskendusi!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="bg-light py-4 mt-auto">
        <div class="container text-center">
            <p class="mb-2">Spordisaali Treeningute Registreerimissüsteem</p>
            <p class="text-muted small mb-0">© <?= date('Y') ?> Kõik õigused kaitstud</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const alertButtons = document.querySelectorAll('.alert-dismissible .btn-close');
            alertButtons.forEach(button => {
                button.addEventListener('click', function () {
                    this.parentElement.style.display = 'none';
                });
            });
        });
    </script>
</body>
</html>
