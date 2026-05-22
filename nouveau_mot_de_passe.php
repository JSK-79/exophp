<?php
session_start();
require_once 'config/connexion.php';

$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    header('Location: connexion.php');
    exit;
}

// Verifier que le token est valide et non expire
$stmt = $pdo->prepare(
    "SELECT rt.id, rt.utilisateur_id
     FROM reset_tokens rt
     WHERE rt.token = :token
     AND rt.expire_le > NOW()
     AND rt.utilise = 0
     LIMIT 1"
);
$stmt->execute([':token' => $token]);
$reset = $stmt->fetch();

if (!$reset) {
    $_SESSION['erreur_connexion'] = "Ce lien est invalide ou a expire. Faites une nouvelle demande.";
    header('Location: connexion.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau mot de passe — MonSite</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <a class="logo" href="#">MonSite</a>
</nav>

<div class="container">
    <h1>Nouveau mot de passe</h1>
    <p class="subtitle">Choisissez un nouveau mot de passe securise</p>

    <?php if (!empty($_SESSION['erreur_nouveau_mdp'])): ?>
        <div class="alerte alerte-erreur">
            <?= htmlspecialchars($_SESSION['erreur_nouveau_mdp']) ?>
        </div>
        <?php unset($_SESSION['erreur_nouveau_mdp']); ?>
    <?php endif; ?>

    <form action="traitement_nouveau_mdp.php" method="POST">
        <!-- Token passe en champ cache -->
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="form-group">
            <label for="mot_de_passe">Nouveau mot de passe</label>
            <input type="password"
                   id="mot_de_passe"
                   name="mot_de_passe"
                   placeholder="Minimum 8 caracteres"
                   required>
        </div>

        <div class="form-group">
            <label for="confirmer_mdp">Confirmer le mot de passe</label>
            <input type="password"
                   id="confirmer_mdp"
                   name="confirmer_mdp"
                   placeholder="Retapez le meme mot de passe"
                   required>
        </div>

        <button type="submit" class="btn">Enregistrer le nouveau mot de passe</button>
    </form>
</div>

</body>
</html>