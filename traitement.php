<?php
session_start();
include "connexiondb.php";

if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['pass'];

    // 1. On cherche seulement par email
    $req = $connexion->prepare("SELECT * FROM users WHERE email = ?");
    $req->bind_param("s", $email);
    $req->execute();
    $result = $req->get_result();

    if($result->num_rows == 1){
        $user = $result->fetch_assoc();
        
        // 2. On vérifie le mot de passe hashé
        if(password_verify($password, $user['pass'])){
            $_SESSION['user_id'] = $user['Id'];
            $_SESSION['fist_name'] = $user['fist_name'];
            $_SESSION['role'] = $user['role'];
             $_SESSION['avatar'] = $user['photo_profil'] !='' ? $user['photo_profil'] : 'avatar.jpg';

            if($user['role'] == 'projectlead'){
                header("Location: dashboard_chef.php"); exit();
            } elseif($user['role'] == 'admin'){
                header("Location: dashboard_admin.php"); exit();
            } elseif($user['role'] == 'member'){
                header("Location: dashboard_member.php"); exit();
            }
        } else {
            $erreur = "Identifiants Incorrects";
        }
    } else {
        $erreur = "Identifiants Incorrects";
    }
}
?>