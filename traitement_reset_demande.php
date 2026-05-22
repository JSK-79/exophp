<?php
session_start();
require_once 'config/connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: mot_de_passe_oublie.php');
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['erreur_reset'] = "Veuillez entrer une adresse email valide.";
    header('Location: mot_de_passe_oublie.php');
    exit;
}

// Chercher l'utilisateur
$stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

// SECURITE : meme message si email existe ou pas
// pour ne pas divulguer quels emails sont inscrits
if ($user) {
    // Supprimer les anciens tokens de cet utilisateur
    $stmt = $pdo->prepare("DELETE FROM reset_tokens WHERE utilisateur_id = :id");
    $stmt->execute([':id' => $user['id']]);

    // Generer un token unique et securise
    $token     = bin2hex(random_bytes(32)); // 64 caracteres aleatoires
    $expire_le = date('Y-m-d H:i:s', time() + 3600); // Expire dans 1 heure

    // Sauvegarder le token en BDD
    $stmt = $pdo->prepare(
        "INSERT INTO reset_tokens (utilisateur_id, token, expire_le)
         VALUES (:id, :token, :expire)"
    );
    $stmt->execute([
        ':id'     => $user['id'],
        ':token'  => $token,
        ':expire' => $expire_le,
    ]);

    // Construire le lien de reinitialisation
    $lien = "http://localhost/Basephp/nouveau_mot_de_passe.php?token=" . $token;

    // Envoyer l'email avec mail()
    $sujet  = "Reinitialisation de votre mot de passe — MonSite";
    $message = "Bonjour,\n\n";
    $message .= "Vous avez demande a reinitialiser votre mot de passe.\n\n";
    $message .= "Cliquez sur ce lien (valable 1 heure) :\n";
    $message .= $lien . "\n\n";
    $message .= "Si vous n'avez pas fait cette demande, ignorez cet email.\n\n";
    $message .= "L'equipe MonSite";

    $headers = "From: noreply@monsite.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    mail($email, $sujet, $message, $headers);
}

// Message generique dans tous les cas
$_SESSION['succes_reset'] = "Si cet email existe, un lien de reinitialisation a ete envoye.";
header('Location: mot_de_passe_oublie.php');
exit;