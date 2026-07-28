<?php
include "connexiondb.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_GET['delete_user']) ? intval($_GET['delete_user']) : 0);

if ($id > 0) {
    $id = mysqli_real_escape_string($connexion, $id);

    mysqli_query($connexion, "DELETE FROM comments WHERE Id_users = '$id'");
    mysqli_query($connexion, "DELETE FROM task WHERE Id_users = '$id'");
    mysqli_query($connexion, "DELETE FROM project WHERE Id_users = '$id'");
    mysqli_query($connexion, "DELETE FROM users WHERE Id = '$id'");

    header("Location: dashboard_admin.php?page=users&deleted=1");
    exit;
}

header("Location: dashboard_admin.php?page=users");
exit;
?>