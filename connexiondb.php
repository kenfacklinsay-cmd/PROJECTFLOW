<?php
$serveur = '127.0.0.1';
$utilisateur = 'root';
$motdepasse = "";
$base = "projectflow";

$connexion = new mysqli($serveur, $utilisateur, $motdepasse, $base);

if ($connexion){
    // Connexion ok, on enlève le echo pour pas casser les pages
    // echo "User saved successfully"; 
}
else{
    echo "Error:" . $connexion->connect_error;
}

// =====  PARAMETRES DE L'APP =====
$APP_NAME = "ProjectFlow";
$ADMIN_EMAIL = "admin@mail.com";

?>