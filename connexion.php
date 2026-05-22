<?php
session_start();
require_once 'config/connexion.php';

// Si deja connecte via session
if (!empty($_SESSION['utilisateur_id'])) {
    header('Location: accueil.php');
    exit;
}

// Verifier le cookie "Se souvenir de moi"
if (!empty($_COOKIE['remember_me'])) {
    $cookie_parts = explode(':', $_COOKIE['remember_me']);

    if (count($cookie_parts) === 2) {
        $cookie_id    = (int) $cookie_parts[0];
        $cookie_token = $cookie_parts[1];

        // Chercher l'utilisateur avec ce token
        $stmt = $pdo->prepare(
            "SELECT id, prenom, email
             FROM utilisateurs
             WHERE id = :id AND remember_token = :token
             LIMIT 1"
        );
        $stmt->execute([
            ':id'    => $cookie_id,
            ':token' => $cookie_token,
        ]);
        $user = $stmt->fetch();

        if ($user) {
            // Reconnecter automatiquement
            session_regenerate_id(true);
            $_SESSION['utilisateur_id']     = $user['id'];
            $_SESSION['utilisateur_prenom'] = $user['prenom'];
            $_SESSION['utilisateur_email']  = $user['email'];
            header('Location: accueil.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html> 
<html lang="fr"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <title>Connexion</title> 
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
    <h1>Connexion</h1> 
    <p class="subtitle">Heureux de vous revoir !</p> 
 
    <!-- Message de succes apres inscription --> 
    <?php if (!empty($_SESSION['succes_inscription'])): ?> 
        <div class="alerte alerte-succes"> 
            <?= htmlspecialchars($_SESSION['succes_inscription']) ?> 
        </div> 
        <?php unset($_SESSION['succes_inscription']); ?> 
    <?php endif; ?> 
 
    <!-- Message d'erreur de connexion --> 
    <?php if (!empty($_SESSION['erreur_connexion'])): ?> 
        <div class="alerte alerte-erreur"> 
            <?= htmlspecialchars($_SESSION['erreur_connexion']) ?> 
        </div> 
        <?php unset($_SESSION['erreur_connexion']); ?> 
    <?php endif; ?> 
 
    <form action="traitement_connexion.php" method="POST"> 
 
        <div class="form-group"> 
            <label for="email">Adresse email</label> 
            <input type="email" 
                   id="email" 
                   name="email" 
                   placeholder="exemple@email.com" 
                   value="<?= htmlspecialchars($_SESSION['old_email_connexion'] ?? '') ?>" 
                   required> 
            <?php unset($_SESSION['old_email_connexion']); ?> 
        </div> 
 
        <div class="form-group"> 
            <label for="mot_de_passe">Mot de passe</label> 
            <input type="password" 
                   id="mot_de_passe"
                    name="mot_de_passe" 
                   placeholder="Votre mot de passe" 
                   required> 
        </div> 
        <!-- Ajouter avant le bouton Se connecter -->
        <div class="form-group" style="display:flex; align-items:center; gap:10px;">
            <input type="checkbox"
           id="remember_me"
           name="remember_me"
           value="1"
           style="width:auto; cursor:pointer;">
            <label for="remember_me" style="margin:0; cursor:pointer; font-weight:normal;">
            Se souvenir de moi (30 jours)
            </label>
        </div>
 
        <button type="submit" class="btn">Se connecter</button> 
    </form> 
 
    <div class="form-footer"> 
        Pas encore de compte ? 
        <a href="inscription.php">S'inscrire gratuitement</a> 
    </div> 
</div> 
 
</body> 
</html> 