 <?php session_start(); include 
 'connexiondb.php'; ?>

<h3>Ma Photo de Profil</h3>
<img src="uploads/<?php echo $_SESSION['avatar']; ?>" width="100" style="border-radius:50%;">

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="photo" accept="image/*" required>
    <button type="submit" name="upload">Changer</button>
</form>

 <?php
if(isset($_POST['upload'])){
    $dossier = "uploads/";
    $nom_fichier = time() . '_' . basename($_FILES["photo"]["name"]); // pour éviter les doublons
    $cible = $dossier . $nom_fichier;

    // 1. Déplacer la photo dans le dossier uploads
    if(move_uploaded_file($_FILES["photo"]["tmp_name"], $cible)){
        
        // 2. Mettre à jour la BDD avec le nouveau nom - VERSION MYSQLI
        $user_id = $_SESSION['user_id'];
        $sql = "UPDATE users SET photo_profil = '$nom_fichier' WHERE id = '$user_id'";
        }
       if( $connexion->query($sql)){

        // 3. Mettre à jour la session direct pour que le header change
        $_SESSION['avatar'] = $nom_fichier;
        
        echo "Photo mise à jour !";
        header("Location: profil.php"); // refresh
        exit();
    } else {
        echo "Erreur upload";
    }
}
?>