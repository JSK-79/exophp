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
    "SELECT prenom, nom, email, photo_profil
     FROM utilisateurs
     WHERE id = :id
     LIMIT 1"
);
$stmt->execute([':id' => $_SESSION['utilisateur_id']]);
$user = $stmt->fetch();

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
    <title>Mon Profil — MonSite</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <a class="logo" href="#">MonSite</a>
    <div>
        <span style="color:#a8d8ea; margin-right:10px;">
            Bonjour, <?= htmlspecialchars($user['prenom']) ?> !
        </span>
        <a href="accueil.php">Accueil</a>
        <a href="deconnexion.php">Se deconnecter</a>
    </div>
</nav>

<div class="container">
    <h1>Mon Profil</h1>
    <p class="subtitle">Modifiez vos informations</p>

    <!-- Message succes -->
    <?php if (!empty($_SESSION['succes_profil'])): ?>
        <div class="alerte alerte-succes">
            <?= htmlspecialchars($_SESSION['succes_profil']) ?>
        </div>
        <?php unset($_SESSION['succes_profil']); ?>
    <?php endif; ?>

    <!-- Message erreur -->
    <?php if (!empty($_SESSION['erreur_profil'])): ?>
        <div class="alerte alerte-erreur">
            <?= htmlspecialchars($_SESSION['erreur_profil']) ?>
        </div>
        <?php unset($_SESSION['erreur_profil']); ?>
    <?php endif; ?>

    <!-- Photo de profil actuelle -->
    <div style="text-align:center; margin-bottom:20px;">
        <?php if (!empty($user['photo_profil'])): ?>
            <img src="uploads/<?= htmlspecialchars($user['photo_profil']) ?>"
                 alt="Photo de profil"
                 style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:3px solid #1A3A5C;">
        <?php else: ?>
            <div style="width:100px; height:100px; border-radius:50%; background:#f0f4f8;
                        border:3px solid #1A3A5C; display:inline-flex; align-items:center;
                        justify-content:center; font-size:2rem; color:#1A3A5C;">
                <?= strtoupper(substr($user['prenom'], 0, 1)) ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Formulaire modification — enctype obligatoire pour upload fichier -->
    <form action="traitement_profil.php" method="POST" enctype="multipart/form-data">

        <div class="form-group">
            <label for="prenom">Prenom</label>
            <input type="text"
                   id="prenom"
                   name="prenom"
                   value="<?= htmlspecialchars($user['prenom']) ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="nom">Nom</label>
            <input type="text"
                   id="nom"
                   name="nom"
                   value="<?= htmlspecialchars($user['nom']) ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="photo_profil">Photo de profil</label>
            <input type="file"
                   id="photo_profil"
                   name="photo_profil"
                   accept="image/jpeg, image/png, image/gif"
                   style="padding:8px;">
            <small style="color:#888;">Formats acceptes : JPG, PNG, GIF. Max 2 Mo.</small>
        </div>

        <button type="submit" class="btn">Enregistrer les modifications</button>
    </form>

    <div class="form-footer">
        <a href="accueil.php">Retour a l'accueil</a>
    </div>
</div>

</body>
</html>









