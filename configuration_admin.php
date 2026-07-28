<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>configuration_admin</title>
    <link rel="stylesheet" href="asset/css/co">
</head>
<body>
    <div class="login-box">
    <h2>Configuration du compte administrateur</h2>

    <form action="traitement_configuration.php" method="POST">

        <label>First name</label><br>
        <input type="text" name="first_name" required><br><br>

        <label>Last name</label><br>
        <input type="text" name="last_name" required><br><br>

        <label>Email</label><br>
        <input type="email" name="email" required><br><br>

        <label>New password</label><br>
        <input type="password" name="password" required><br><br>

        <label>Confirm password</label><br>
        <input type="password" name="confirm_password" required><br><br>

        <button type="submit">Save</button>

    </form>

</div>
</body>
</html>