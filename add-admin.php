<?php   
 include "connexiondb.php";

$pass = password_hash("1234", PASSWORD_DEFAULT); // Le mdp sera 1234

$email = "nouveau@admin.com"; // 1. Il faut donner un email
$role = "admin";
$first_connexion = 1; // 2. Il faut mettre 1 pour forcer la config

$sql = "INSERT INTO users (email, pass, role, first_connexion) VALUES ('$email', '$pass', '$role', $first_connexion)";
$connexion->query($sql);

echo "Admin créé avec succès. Email: $email | Mot de passe: 1234";


?>