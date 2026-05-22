<?php
session_start();
require_once 'config/connexion.php';

// Protection
if (empty($_SESSION['utilisateur_id'])) {
    header('Location: connexion.php');
    exit;
}

// 1. Methode POST uniquement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profil.php');
    exit;
}

// 2. Recuperation des donnees
$prenom = trim($_POST['prenom'] ?? '');
$nom    = trim($_POST['nom']    ?? '');

// 3. Validation
if (empty($prenom) || empty($nom)) {
    $_SESSION['erreur_profil'] = "Le prenom et le nom sont obligatoires.";
    header('Location: profil.php');
    exit;
}

if (strlen($prenom) < 2 || strlen($prenom) > 100) {
    $_SESSION['erreur_profil'] = "Le prenom doit avoir entre 2 et 100 caracteres.";
    header('Location: profil.php');
    exit;
}

if (strlen($nom) < 2 || strlen($nom) > 100) {
    $_SESSION['erreur_profil'] = "Le nom doit avoir entre 2 et 100 caracteres.";
    header('Location: profil.php');
    exit;
}

// 4. Gestion de l'upload photo
$photo_profil = null;

if (!empty($_FILES['photo_profil']['name'])) {

    $fichier      = $_FILES['photo_profil'];
    $nom_fichier  = $fichier['name'];
    $taille       = $fichier['size'];
    $tmp          = $fichier['tmp_name'];
    $erreur_upload = $fichier['error'];

    // 4a. Verifier qu'il n'y a pas d'erreur d'upload
    if ($erreur_upload !== UPLOAD_ERR_OK) {
        $_SESSION['erreur_profil'] = "Erreur lors de l'upload du fichier.";
        header('Location: profil.php');
        exit;
    }

    // 4b. Verifier la taille (max 2 Mo)
    if ($taille > 2 * 1024 * 1024) {
        $_SESSION['erreur_profil'] = "La photo ne doit pas depasser 2 Mo.";
        header('Location: profil.php');
        exit;
    }

    // 4c. Verifier le type MIME reel du fichier
    $types_autorises = ['image/jpeg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $type_mime = finfo_file($finfo, $tmp);
    finfo_close($finfo);

    if (!in_array($type_mime, $types_autorises)) {
        $_SESSION['erreur_profil'] = "Format non autorise. Utilisez JPG, PNG ou GIF.";
        header('Location: profil.php');
        exit;
    }

    // 4d. Generer un nom unique pour eviter les conflits
    $extension   = pathinfo($nom_fichier, PATHINFO_EXTENSION);
    $nouveau_nom = uniqid('photo_', true) . '.' . strtolower($extension);

    // 4e. Creer le dossier uploads/ s'il n'existe pas
    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }

    // 4f. Deplacer le fichier dans uploads/
    if (!move_uploaded_file($tmp, 'uploads/' . $nouveau_nom)) {
        $_SESSION['erreur_profil'] = "Impossible de sauvegarder la photo.";
        header('Location: profil.php');
        exit;
    }

    $photo_profil = $nouveau_nom;
}

// 5. Mise a jour en BDD
if ($photo_profil) {
    // Avec nouvelle photo
    $stmt = $pdo->prepare(
        "UPDATE utilisateurs
         SET prenom = :prenom, nom = :nom, photo_profil = :photo
         WHERE id = :id"
    );
    $stmt->execute([
        ':prenom' => $prenom,
        ':nom'    => $nom,
        ':photo'  => $photo_profil,
        ':id'     => $_SESSION['utilisateur_id'],
    ]);
} else {
    // Sans nouvelle photo
    $stmt = $pdo->prepare(
        "UPDATE utilisateurs
         SET prenom = :prenom, nom = :nom
         WHERE id = :id"
    );
    $stmt->execute([
        ':prenom' => $prenom,
        ':nom'    => $nom,
        ':id'     => $_SESSION['utilisateur_id'],
    ]);
}

// 6. Mettre a jour la session avec le nouveau prenom
$_SESSION['utilisateur_prenom'] = $prenom;

$_SESSION['succes_profil'] = "Profil mis a jour avec succes !";
header('Location: profil.php');
exit;