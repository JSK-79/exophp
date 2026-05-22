<?php
session_start();
require_once 'config/connexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: connexion.php');
    exit;
}

$token       = trim($_POST['token']        ?? '');
$mdp         = trim($_POST['mot_de_passe'] ?? '');
$mdp_confirm = trim($_POST['confirmer_mdp']?? '');

// Revalider le token
$stmt = $pdo->prepare(
    "SELECT id, utilisateur_id FROM reset_tokens
     WHERE token = :token
     AND expire_le > NOW()
     AND utilise = 0
     LIMIT 1"
);
$stmt->execute([':token' => $token]);
$reset = $stmt->fetch();

if (!$reset) {
    $_SESSION['erreur_connexion'] = "Ce lien est invalide ou a expire.";
    header('Location: connexion.php');
    exit;
}

// Validation mot de passe
if (strlen($mdp) < 8) {
    $_SESSION['erreur_nouveau_mdp'] = "Le mot de passe doit avoir au moins 8 caracteres.";
    header('Location: nouveau_mot_de_passe.php?token=' . urlencode($token));
    exit;
}

if ($mdp !== $mdp_confirm) {
    $_SESSION['erreur_nouveau_mdp'] = "Les mots de passe ne correspondent pas.";
    header('Location: nouveau_mot_de_passe.php?token=' . urlencode($token));
    exit;
}

// Hasher le nouveau mot de passe
$mdp_hache = password_hash($mdp, PASSWORD_DEFAULT);

// Mettre a jour le mot de passe
$stmt = $pdo->prepare(
    "UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id = :id"
);
$stmt->execute([
    ':mdp' => $mdp_hache,
    ':id'  => $reset['utilisateur_id'],
]);

// Marquer le token comme utilise
$stmt = $pdo->prepare("UPDATE reset_tokens SET utilise = 1 WHERE id = :id");
$stmt->execute([':id' => $reset['id']]);

$_SESSION['succes_inscription'] = "Mot de passe modifie avec succes ! Connectez-vous.";
header('Location: connexion.php');
exit;