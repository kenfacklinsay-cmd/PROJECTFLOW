<?php
include "connexiondb.php";

if($_SESSION['role']!= 'admin'){
    header("location:dashboard_admin.php");
    exit();
}
$id = $_GET['id'];
$resultat = mysqli_query($connexion, "SELECT * FROM users WHERE Id=$id");
$row = mysqli_fetch_assoc($resultat);

if(isset($_POST['update_user'])){
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    $sql = "UPDATE users SET first_name= '$first_name', last_name = '$last_name', email = '$email', role = '$role' WHERE Id=$id";
    mysqli_query($connexion, $sql);
    header("location: dashboard_admin.phppage=users&updated=1");
    exit();
}
?>

<form method="POST">
    <h2>modifier utilisateur</h2>
    <input type="text" name="first_name" value="<?php echo $row['first_name']; ?>" required>
    <input type="text" name="last_name" value="<?php echo $row['last_name']; ?>" required>
    <input type="text" name="email" value="<?php echo $row['email']; ?>" required>
    <select name = "role" >
    <option value="member" <?php if ($row['role']== 'member') echo'selected'; ?>> member</option>
    <option value="projectlead" <?php if ($row['role']== 'projectlead') echo'selected'; ?>> projectlead</option>
    <option value="admin" <?php if ($row['role']== 'admin') echo'selected'; ?>>admin</option>
    <button type="submit name='update_user"> Mettre a jour</button>
    </select>
</form>