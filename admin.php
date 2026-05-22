<?php
session_start();
require_once 'config/connexion.php';

// Protection : connecte ET role admin uniquement
if (empty($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}

// Verifier le role depuis la BDD
$stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $_SESSION['utilisateur_id']]);
$current_user = $stmt->fetch();

if (!$current_user || $current_user['role'] !== 'admin') {
    // L'utilisateur n'est pas admin : acces refuse
    header('Location: accueil.php');
    exit;
}

// Recuperer tous les utilisateurs
$stmt = $pdo->query(
    "SELECT id, prenom, nom, email, role, date_inscription
     FROM utilisateurs
     ORDER BY date_inscription DESC"
);
$utilisateurs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration — MonSite</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        thead {
            background-color: #1A3A5C;
            color: white;
        }
        th, td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        tbody tr:hover {
            background-color: #f0f4f8;
        }
        .badge-admin {
            background: #1F6FEB;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-user {
            background: #e9ecef;
            color: #555;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<nav>
    <a class="logo" href="#">MonSite — Admin</a>
    <div>
        <span style="color:#a8d8ea; margin-right:10px;">
            Bonjour, <?= htmlspecialchars($_SESSION['utilisateur_prenom']) ?> !
        </span>
        <a href="accueil.php">Accueil</a>
        <a href="deconnexion.php">Se deconnecter</a>
    </div>
</nav>

<div class="admin-container">
    <h1 style="color:#1A3A5C;">Panneau d'administration</h1>
    <p style="color:#888;">
        <?= count($utilisateurs) ?> utilisateur(s) inscrit(s)
    </p>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Prenom</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Role</th>
                <th>Inscription</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['prenom']) ?></td>
                    <td><?= htmlspecialchars($u['nom']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <?php if ($u['role'] === 'admin'): ?>
                            <span class="badge-admin">Admin</span>
                        <?php else: ?>
                            <span class="badge-user">User</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($u['date_inscription'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>