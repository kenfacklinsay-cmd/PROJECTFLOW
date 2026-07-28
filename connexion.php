<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>connexion</title>
    <link rel="stylesheet" href="asset/css/connexion.css">
</head>
<body>

    <div class="login-box">
       <h2>Login</h2>
       <p> Welcome back please login to your account</p>

       <?php if(isset($_GET['error'])) echo "style='color:red' incorrect"?>
        <form action="traitement.php" method="POST">

          <label>Email</label><br>
          <input type="email" name="email" required><br><br>

          <label>Password</label><br>
          <input type="password" name="pass"  required><br><br>

          <button type="submit" name="login">Login</button>

       </form>
   </div>
</body>
</html>