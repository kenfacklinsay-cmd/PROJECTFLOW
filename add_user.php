<?php
include 'connexiondb.php';

if(isset($_POST['save_user'])){
$fist_name = $_POST['fist_name'];
$last_name = $_POST['last_name'];
$email = $_POST['email'];
$role = $_POST['role'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

$sql = "INSERT INTO users (fist_name, last_name, email, pass, role) VALUES ('$fist_name', '$last_name', '$email','$password', '$role')";

if(mysqli_query($connexion, $sql)){
    header("Location: dashboard_admin.php?page=users&success=1");
    exit();
} else {
    echo "ERREUR SQL: " . mysqli_error($connexion); // Ça va nous dire c'est quoi le vrai problème
}
}
?>