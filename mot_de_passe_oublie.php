<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mot de passe oublie — MonSite</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <a class="logo" href="#">MonSite</a>
    <div>
        <a href="inscription.php">S'inscrire</a>
        <a href="connexion.php">Se connecter</a>
    </div>
</nav>

<div class="container">
    <h1>Mot de passe oublie</h1>
    <p class="subtitle">Entrez votre email pour recevoir un lien de reinitialisation</p>

    <?php if (!empty($_SESSION['succes_reset'])): ?>
        <div class="alerte alerte-succes">
            <?= htmlspecialchars($_SESSION['succes_reset']) ?>
        </div>
        <?php unset($_SESSION['succes_reset']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['erreur_reset'])): ?>
        <div class="alerte alerte-erreur">
            <?= htmlspecialchars($_SESSION['erreur_reset']) ?>
        </div>
        <?php unset($_SESSION['erreur_reset']); ?>
    <?php endif; ?>

    <form action="traitement_reset_demande.php" method="POST">
        <div class="form-group">
            <label for="email">Adresse email</label>
            <input type="email"
                   id="email"
                   name="email"
                   placeholder="exemple@email.com"
                   required>
        </div>
        <button type="submit" class="btn">Envoyer le lien</button>
    </form>

    <div class="form-footer">
        <a href="connexion.php">Retour a la connexion</a>
    </div>
</div>

</body>
</html>