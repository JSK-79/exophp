<?php
session_start();
require_once 'config/connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: connexion.php');
    exit;
}

$email = trim($_POST['email']        ?? '');
$mdp   = trim($_POST['mot_de_passe'] ?? '');

if (empty($email) || empty($mdp)) {
    $_SESSION['erreur_connexion'] = "Veuillez remplir tous les champs.";
    header('Location: connexion.php');
    exit;
}

// Recherche utilisateur
$stmt = $pdo->prepare(
    "SELECT id, prenom, email, mot_de_passe, tentatives_connexion, bloque_jusqu_a
     FROM utilisateurs
     WHERE email = :email
     LIMIT 1"
);
$stmt->execute([':email' => $email]);
$utilisateur = $stmt->fetch();

// Verifier si le compte est bloque
if ($utilisateur && !empty($utilisateur['bloque_jusqu_a'])) {
    $bloque_jusqu_a = strtotime($utilisateur['bloque_jusqu_a']);

    if (time() < $bloque_jusqu_a) {
        $minutes_restantes = ceil(($bloque_jusqu_a - time()) / 60);
        $_SESSION['erreur_connexion'] = "Compte bloque. Reessayez dans " . $minutes_restantes . " minute(s).";
        $_SESSION['old_email_connexion'] = $email;
        header('Location: connexion.php');
        exit;
    } else {
        // Debloquer le compte si le temps est ecoule
        $stmt = $pdo->prepare(
            "UPDATE utilisateurs
             SET tentatives_connexion = 0, bloque_jusqu_a = NULL
             WHERE id = :id"
        );
        $stmt->execute([':id' => $utilisateur['id']]);
        $utilisateur['tentatives_connexion'] = 0;
        $utilisateur['bloque_jusqu_a'] = null;
    }
}

// Verification mot de passe
$hash_test   = $utilisateur ? $utilisateur['mot_de_passe'] : '';
$mdp_correct = password_verify($mdp, $hash_test);

if (!$utilisateur || !$mdp_correct) {

    if ($utilisateur) {
        $nouvelles_tentatives = $utilisateur['tentatives_connexion'] + 1;

        if ($nouvelles_tentatives >= 5) {
            // Bloquer le compte 15 minutes
            $bloque_jusqu_a = date('Y-m-d H:i:s', time() + 15 * 60);
            $stmt = $pdo->prepare(
                "UPDATE utilisateurs
                 SET tentatives_connexion = :tentatives, bloque_jusqu_a = :bloque
                 WHERE id = :id"
            );
            $stmt->execute([
                ':tentatives' => $nouvelles_tentatives,
                ':bloque'     => $bloque_jusqu_a,
                ':id'         => $utilisateur['id'],
            ]);
            $_SESSION['erreur_connexion'] = "Trop de tentatives. Compte bloque 15 minutes.";
        } else {
            // Incrementer les tentatives
            $stmt = $pdo->prepare(
                "UPDATE utilisateurs
                 SET tentatives_connexion = :tentatives
                 WHERE id = :id"
            );
            $stmt->execute([
                ':tentatives' => $nouvelles_tentatives,
                ':id'         => $utilisateur['id'],
            ]);
            $restantes = 5 - $nouvelles_tentatives;
            $_SESSION['erreur_connexion'] = "Email ou mot de passe incorrect. " . $restantes . " tentative(s) restante(s).";
        }
    } else {
        $_SESSION['erreur_connexion'] = "Email ou mot de passe incorrect.";
    }

    $_SESSION['old_email_connexion'] = $email;
    header('Location: connexion.php');
    exit;
}

// Connexion reussie : reinitialiser les tentatives
$stmt = $pdo->prepare(
    "UPDATE utilisateurs
     SET tentatives_connexion = 0, bloque_jusqu_a = NULL
     WHERE id = :id"
);
$stmt->execute([':id' => $utilisateur['id']]);

session_regenerate_id(true);
$_SESSION['utilisateur_id']     = $utilisateur['id'];
$_SESSION['utilisateur_prenom'] = $utilisateur['prenom'];
$_SESSION['utilisateur_email']  = $utilisateur['email'];

header('Location: accueil.php');
exit;
// Gestion du "Se souvenir de moi"
if (!empty($_POST['remember_me'])) {

    // Generer un token unique
    $remember_token = bin2hex(random_bytes(32));

    // Sauvegarder le token en BDD
    $stmt = $pdo->prepare(
        "UPDATE utilisateurs SET remember_token = :token WHERE id = :id"
    );
    $stmt->execute([
        ':token' => $remember_token,
        ':id'    => $utilisateur['id'],
    ]);

    // Creer le cookie valable 30 jours
    // Format : id:token pour pouvoir identifier l'utilisateur
    setcookie(
        'remember_me',
        $utilisateur['id'] . ':' . $remember_token,
        time() + (30 * 24 * 60 * 60), // 30 jours en secondes
        '/',
        '',
        false, // true en production avec HTTPS
        true   // httponly : inaccessible en JavaScript
    );
}