<?php
session_start();
include "connexiondb.php";

if(isset($_POST['update_user'])){
    $id = $_POST['id'];
    $fist_name = $_POST['fist_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    $sql = "UPDATE users SET 
            fist_name='$fist_name', 
            last_name='$last_name', 
            email='$email', 
            role='$role' 
            WHERE Id='$id'";
    
    $connexion->query($sql);
    header("Location: dashboard_admin.php?page=users&success=2"); // success=2 pour "modifié"
    exit();
}
?>