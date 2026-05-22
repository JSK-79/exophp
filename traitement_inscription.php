<?php
session_start();
require_once 'config/connexion.php';

// 1. Methode POST uniquement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inscription.php');
    exit;
}

// 2. Recuperation des donnees
$prenom      = trim($_POST['prenom']       ?? '');
$nom         = trim($_POST['nom']          ?? ''); // NOUVEAU
$email       = trim($_POST['email']        ?? '');
$mdp         = trim($_POST['mot_de_passe'] ?? '');
$mdp_confirm = trim($_POST['confirmer_mdp']?? '');

// 3a. Champs vides
if (empty($prenom) || empty($nom) || empty($email) || empty($mdp) || empty($mdp_confirm)) {
    $_SESSION['erreur_inscription'] = "Tous les champs sont obligatoires.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_nom']    = $nom; // NOUVEAU
    $_SESSION['old_email']  = $email;
    header('Location: inscription.php');
    exit;
}

// 3b. Format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['erreur_inscription'] = "L'adresse email n'est pas valide.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_nom']    = $nom;
    header('Location: inscription.php');
    exit;
}

// 3c. Longueur prenom
if (strlen($prenom) < 2 || strlen($prenom) > 100) {
    $_SESSION['erreur_inscription'] = "Le prenom doit avoir entre 2 et 100 caracteres.";
    $_SESSION['old_nom']   = $nom;
    $_SESSION['old_email'] = $email;
    header('Location: inscription.php');
    exit;
}

// 3d. Longueur nom — NOUVEAU
if (strlen($nom) < 2 || strlen($nom) > 100) {
    $_SESSION['erreur_inscription'] = "Le nom doit avoir entre 2 et 100 caracteres.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_email']  = $email;
    header('Location: inscription.php');
    exit;
}

// 3e. Longueur mot de passe
if (strlen($mdp) < 8) {
    $_SESSION['erreur_inscription'] = "Le mot de passe doit avoir au moins 8 caracteres.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_nom']    = $nom;
    $_SESSION['old_email']  = $email;
    header('Location: inscription.php');
    exit;
}

// 3f. Confirmation mot de passe
if ($mdp !== $mdp_confirm) {
    $_SESSION['erreur_inscription'] = "Les mots de passe ne correspondent pas.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_nom']    = $nom;
    $_SESSION['old_email']  = $email;
    header('Location: inscription.php');
    exit;
}

// 4. Email deja utilise ?
$stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    $_SESSION['erreur_inscription'] = "Cette adresse email est deja utilisee.";
    $_SESSION['old_prenom'] = $prenom;
    $_SESSION['old_nom']    = $nom;
    header('Location: inscription.php');
    exit;
}

// 5. Hashage du mot de passe
$mdp_hache = password_hash($mdp, PASSWORD_DEFAULT);

// 6. Insertion en BDD
$stmt = $pdo->prepare(
    "INSERT INTO utilisateurs (prenom, nom, email, mot_de_passe)
     VALUES (:prenom, :nom, :email, :mdp)"
);
$resultat = $stmt->execute([
    ':prenom' => $prenom,
    ':nom'    => $nom, // NOUVEAU
    ':email'  => $email,
    ':mdp'    => $mdp_hache,
]);

// 7. Redirection
if ($resultat) {
    $_SESSION['succes_inscription'] = "Compte cree avec succes ! Connectez-vous maintenant.";
    header('Location: connexion.php');
} else {
    $_SESSION['erreur_inscription'] = "Une erreur est survenue. Veuillez reessayer.";
    header('Location: inscription.php');
}
exit;