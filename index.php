<?php
session_start();
require_once 'config/connexion.php';

// Protection de la page
if (empty($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}

// Recuperer les infos depuis la BDD
$stmt = $pdo->prepare(
    "SELECT prenom, nom, email, date_inscription
     FROM utilisateurs
     WHERE id = :id
     LIMIT 1"
);
$stmt->execute([':id' => $_SESSION['utilisateur_id']]);
$user = $stmt->fetch();

// Si compte supprime, on deconnecte
if (!$user) {
    session_destroy();
    header('Location: connexion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Accueil — MonSite</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <a class="logo" href="#">MonSite</a>
    <div>
        <span style="color:#a8d8ea; margin-right:10px;">
            Bonjour, <?= htmlspecialchars($user['prenom']) ?> !
        </span>
        <a href="deconnexion.php">Se deconnecter</a>
    </div>
</nav>

<div class="welcome-box">
    <h1>Bienvenue sur votre espace !</h1>

    <div class="badge-email">
        <?= htmlspecialchars($user['email']) ?>
    </div>

    <p>
        Bonjour <strong><?= htmlspecialchars($user['prenom']) ?> <?= htmlspecialchars($user['nom']) ?></strong>,
        vous etes connecte avec succes.
    </p>

    <!-- NOUVEAU : date formatee -->
    <p style="color:#aaa; font-size:0.85rem;">
        Membre depuis le <?= date('d/m/Y \à H\hi', strtotime($user['date_inscription'])) ?>
    </p>

    <!-- NOUVEAU : bouton profil -->
    <a href="profil.php" class="btn" style="max-width:200px; display:inline-block; background-color:#1A3A5C; margin-bottom:12px;">
        Modifier mon profil
    </a>
    <br>
    <a href="deconnexion.php" class="btn" style="max-width:200px; display:inline-block;">
        Se deconnecter
    </a>
</div>

</body>
</html>