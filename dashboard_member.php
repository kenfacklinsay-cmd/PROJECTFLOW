<?php
session_start();

// Ensure $name is defined to avoid undefined variable notice
$name = isset($_SESSION['name']) ? $_SESSION['name'] : 'Member';

// Provide safe defaults for counts if not set elsewhere
$total_projets = isset($total_projets) ? $total_projets : 0;
$total_tasks = isset($total_tasks) ? $total_tasks : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Member</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar { width: 250px; height: 100vh; background: #0d6efd; position: fixed; color: white; }
        .sidebar a { color: white; text-decoration: none; display: block; padding: 12px 20px; }
        .sidebar a.active { background: #0b5ed7; border-radius: 8px; }
        .content { margin-left: 260px; padding: 20px; }
        .card-stat { padding: 20px; border-radius: 12px; color: white; }
        .card-blue { background: #0d6efd; }
        .card-yellow { background: #ffc107; color: black; }
        .card-gray { background: #6c757d; }
        .logo-header{
           height: 120px;       /* on fixe seulement la hauteur */
         width: auto;        /* la largeur s'adapte toute seule */
          object-fit: contain; /* pour ne pas déformer */
         }
    </style>
</head>
<body>

<div class="sidebar p-3">
     <div class="topbar-left">
          <div class="logo">
             <img src="asset/logo.png" alt="ProjectFlow" class="logo-header"">
          </div>
       </div>
    <a href="dashboard_member.php" class="active">🏠 Dashboard</a>
    <a href="member_projects.php">📁 My Projects</a>
    <a href="member_tasks.php">✅ My Tasks</a>
    <a href="deconnexion.php">🚪 Logout</a>
</div>

<div class="content">
    <div class="p-3 bg-light rounded mb-4">
        <h2>🏠 Dashboard Member</h2>
        <p>Welcome, <?php echo strtoupper($name); ?>.</p>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card-stat card-blue">
                <h2><?php echo $total_projets; ?></h2>
                <p>My projects</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-stat card-yellow">
                <h2><?php echo $total_tasks; ?></h2>
                <p>My tasks</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-stat card-gray">
                <h2>Member</h2>
                <p>Role</p>
            </div>
        </div>
    </div>
</div>

</body>
</html>