<?php

include "connexiondb.php";

if (isset ($_GET ["first_name"]) &&  isset ($_GET ["last_name"]) && isset ($_GET ["email"]) &&  isset ($_GET ["phone"]) && isset ($_GET ["role"])){
$first_name = $_GET['first_name'];
$last_name = $_GET['last_name'];
$email = $_GET['email'];
$phone = $_GET['phone'];
$role = $_GET['role'];


 $sql =mysqli_query($connexion," insert into users (  first_name, last_name, email, phone, role) values ('$first_name','$last_name','$email', '$phone', '$role')");

  if($sql){
    echo " enregistrement effectuer";
  } 
  else{
    echo " erreur d'insertion ";
  }

}
?>
 


   
