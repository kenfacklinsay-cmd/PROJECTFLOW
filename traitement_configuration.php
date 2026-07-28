<?php

$connexion = new mysqli("localhost", "root", "", "projectflow");
if($connexion -> connect_error){
    die("Erreur de connexion :" . $connexion-> connect_error);
}


    $first_name=$_POST['first_name'];
    $last_name=$_POST['last_name'];
    $email= $_POST['email'] ;
    $password=$_POST['password'] ;
    $confirm_password=$_POST['confirm_password'] ;


if ($password != $confirm_password) {
    die("Les mots de passe ne correspondent");
    }

$sql =  "UPDATE users SET
   fist_name= '$first_name',
   last_name ='$last_name',
   email = '$email',
   pass = '$password',
   first_connexion=0
   WHERE  role = 'admin' ";

  if ($connexion -> query($sql) === TRUE) {
       header("Location: dashboard_admin.php");
        exit();

} else {
    echo "Erreur :  " .$connexion ->error;
}
$connexion->close();
?>