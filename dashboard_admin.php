<?php
session_start();
include "connexiondb.php"; //pour se connecter a la bd


// les statuts

if (isset($_GET['send'])) $connexion->query("UPDATE project SET statut='pending' WHERE Id=" . intval($_GET['send']) . " AND Id_users=" . $_SESSION['user_id']);
if (isset($_GET['delete'])) $connexion->query("DELETE FROM project WHERE Id=" . intval($_GET['delete']) . " AND Id_users=" . $_SESSION['user_id'] . " AND statut='draft'");
if (isset($_GET['approve'])) $connexion->query("UPDATE project SET statut='approved' WHERE Id=" . intval($_GET['approve']));
if (isset($_GET['reject'])) $connexion->query("UPDATE project SET statut='rejected' WHERE Id=" . intval($_GET['reject']));
if (isset($_GET['finish'])) $connexion->query("UPDATE project SET statut='completed' WHERE Id=" . intval($_GET['finish']));

// SUPPRIMER UN USER
if (isset($_GET['delete_user'])) {
    $delete_id = intval($_GET['delete_user']);

    // Sécurité: empêcher de se supprimer
    if ($delete_id != $_SESSION['user_id']) {
        $connexion->query("DELETE FROM users WHERE Id = $delete_id");
        header("Location: dashboard_admin.php?page=users&deleted=1"); // le &deleted=1 c'est pour ton message
        exit();
    } else {
        echo "<script>alert('You cannot delete yourself');</script>";
    }
}
$settings_file = __DIR__ . '/app_settings.php';
if (!file_exists($settings_file)) {
    file_put_contents($settings_file, "<?php\nreturn " . var_export([
        'app_name' => 'ProjectFlow',
        'admin_email' => 'admin@projectflow.local',
    ], true) . ";\n");
}
$app_settings = include $settings_file;
$APP_NAME = $app_settings['app_name'] ?? 'ProjectFlow';
$ADMIN_EMAIL = $app_settings['admin_email'] ?? 'admin@projectflow.local';

$current_user = null;
if (isset($_SESSION['user_id'])) {
    $user_id = intval($_SESSION['user_id']);
    $result_user = mysqli_query($connexion, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
    if ($result_user && mysqli_num_rows($result_user) === 1) {
        $current_user = mysqli_fetch_assoc($result_user);
    }
}

$resultat = mysqli_query($connexion, "SELECT * FROM users ORDER BY id DESC");
$page = isset($_GET['page']) ? $_GET['page'] : 'accueil';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Admin - ProjectFlow</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial;
            background: #eef2f7;
        }


        /* ===== HEADER AVEC PROFIL ===== */
        .header {
            background: linear-gradient(90deg, #007BFF, #0056b3);
            /* BLEU */
            color: white;
            padding: 15px 30px;
            margin-left: 250px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: calc(100% - 250px);
            z-index: 10;
        }

        .header .profil {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header .profil img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid white;
        }

        /* ===== SIDEBAR BLEUE ===== */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #007BFF, #0056b3);
            /* BLEU DEGRADE */
            height: 100vh;
            color: white;
            position: fixed;
            padding-top: 20px;
        }

        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            font-size: 22px;
        }

        .sidebar a {
            display: block;
            padding: 15px 25px;
            color: white;
            text-decoration: none;
            font-size: 16px;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.2);
            border-left: 5px solid white;
        }

        /* ===== CONTENU ===== */
        .contenu {
            margin-left: 250px;
            padding: 100px 30px 30px 30px;
            /* 100px pour laisser place au header */
        }

        h1 {
            margin-bottom: 20px;
            color: #0056b3;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        th,
        td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #007BFF;
            color: white;
        }

        tr:hover {
            background: #f1f9ff;
        }

        .btn {
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            color: white;

            font-size: 14px;
        }

        .btn-add {
            background: #28a745;
            margin-left: 870px;
        }

        .btn-edit {
            background: #007BFF;
        }

        .btn-delete {
            background: #dc3545;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .top-alert {
            display: none;
            position: fixed;
            top: 20px;
            left: 50%;
            z-index: 1000;
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
            padding: 15px 25px;
            border-radius: 8px;
            transform: translateX(-50%);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .top-alert .btn-ok {
            margin-left: 10px;
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background: #dc3545;
            color: white;
            border-radius: 4px;
        }

        .top-alert .btn-cancel {
            margin-left: 5px;
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background: #6c757d;
            color: white;
            border-radius: 4px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            /* search à gauche, profil à droite */
            padding: 5px 3px;
            background: white;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 50px;
            margin-top: -100px;
            margin-left: -40px;
            margin-right: -35px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notif {
            position: relative;
        }

        .badge {
            position: absolute;
            top: -5px;
            right: -8px;
            background: red;
            color: white;
            font-size: 10px;
            border-radius: 50%;
            padding: 2px 5px;
        }

        .profil {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .profil img {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
        }

        .logo-header {
            height: 120px;
            /* on fixe seulement la hauteur */
            width: auto;
            /* la largeur s'adapte toute seule */
            object-fit: contain;

            /* pour ne pas déformer */
            .users-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin: 20px 25px 10px 25px;
                gap: 15px;
            }

            .users-actions {
                display: flex;
                align-items: center;
                gap: 15px;
            }

            .search-box {
                display: flex;
                align-items: center;
                gap: 8px;
                background: #ffffff;
                padding: 8px 12px;
                border-radius: 999px;
                width: 320px;
                border: 1px solid #dbe3ec;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            }

            .search-box .search-icon {
                font-size: 16px;
            }

            .search-box .search-input {
                border: none;
                outline: none;
                flex: 1;
                background: transparent;
                font-size: 14px;
            }

            .search-box .search-btn {
                border: none;
                background: #0d6efd;
                color: #fff;
                padding: 7px 12px;
                border-radius: 999px;
                cursor: pointer;
                font-size: 13px;
            }

            .search-box .search-btn:hover {
                background: #0b5ed7;
            }

            .topbar {
                display: flex;
                justify-content: flex-end;
                padding: 10px 25px;
            }

            .topbar-right {
                display: flex;
                align-items: center;
                gap: 18px;
            }

            color: white;
        }
    </style>
</head>

<body>

    <div id="topAlert" class="top-alert">
        <span id="topAlertText"> Delete this user ?</span>
        <button id="btnConfirm" class="btn-ok">Ok</button>
        <button onclick="hideAlert()" class="btn-cancel">Annuler</button>
    </div>

    <div class="sidebar">
        <div class="topbar-left">
            <div class="logo">
                <img src="asset/logo.png" alt="ProjectFlow" class="logo-header"">
          </div>
       </div>

        <a href=" dashboard_admin.php?page=accueil" class="<?php echo $page == 'accueil' ? 'active' : ''; ?>">🏠 Dashboard</a>
                <a href="dashboard_admin.php?page=users" class="<?php echo $page == 'users' ? 'active' : ''; ?>">👥 Users</a>
                <a href="dashboard_admin.php?page=projets" class="<?php echo $page == 'projets' ? 'active' : ''; ?>">📁 Projects</a>
                <a href="dashboard_admin.php?page=stats" class="<?php echo $page == 'stats' ? 'active' : ''; ?>">📊 Statistics</a>
                <a href="dashboard_admin.php?page=parametres" class="<?php echo $page == 'parametres' ? 'active' : ''; ?>">⚙ setting</a> <!-- PARAMETRES -->
                <a href="deconnexion.php">🚪 Logout</a>
            </div>



            <div class="contenu">

                <div class="topbar">
                    <div></div>
                    <div class="topbar-right">
                        <span>🔔</span>
                        <div class="profil">
                            <?php $photo = !empty($_SESSION['avatar']) ? $_SESSION['avatar'] : 'avatar.jpg'; ?>
                            <img src="uploads/<?php echo $photo; ?>" alt="photo profil" width="38" height="38">
                            <div class="info-profil">
                                <strong><?php echo $_SESSION['fist_name']; ?></strong>
                                <small><?php echo $_SESSION['role']; ?></small>
                            </div>
                        </div>
                    </div>

                </div>



                <?php if ($page == 'accueil') {
                    // 1. STATS
                    $total_users = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users"))['total'];
                    $total_admins = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users WHERE role='admin'"))['total'];
                    $total_projetlead = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users WHERE role='projectlead'"))['total'];

                    // 2. DERNIERS USERS
                    $sql_users = "SELECT id, fist_name, last_name, email, role FROM users ORDER BY id DESC LIMIT 5";
                    $result_users = mysqli_query($connexion, $sql_users);

                    // 3. ACTIVITÉS RÉCENTES -  simuler avec les derniers users
                    $sql_activity = "SELECT * FROM users ORDER BY id DESC LIMIT 4";
                    $result_activity = mysqli_query($connexion, $sql_activity);

                    echo "<h1>🏠 Dashboard</h1>";

                    // CARTES STATISTIQUES
                    echo "<div style='display:grid; grid-template-columns:repeat(4,1fr); gap:15px; margin-bottom:20px;'>";
                    echo "  <div class='card' style='padding:20px; background:#0d6efd; color:white;'><h2>$total_users</h2><p>Total Users</p></div>";
                    echo "  <div class='card' style='padding:20px; background:#198754; color:white;'><h2>$total_admins</h2><p>Admins</p></div>";
                    echo "  <div class='card' style='padding:20px; background:#ffc107;'><h2> $total_projetlead</h2><p>Projects Leads</p></div>";
                    echo "  <div class='card' style='padding:20px; background:#6c757d; color:white;'><h2>Online</h2><p>Status</p></div>";
                    echo "</div>";

                    // 2 COLONNES : TABLEAU + ACTIVITÉS
                    echo "<div style='display:grid; grid-template-columns:2fr 1fr; gap:20px;'>";

                    // COLONNE GAUCHE : TABLEAU
                    echo "<div class='card' style='padding:20px;'>";
                    echo "<h3>Recent Users</h3><table class='table'>";
                    echo "<tr><th>Name</th><th>Email</th><th>Role</th></tr>";
                    if (mysqli_num_rows($result_users) > 0) {
                        while ($row = mysqli_fetch_assoc($result_users)) {
                            echo "<tr><td>" . $row['fist_name'] . " " . $row['last_name'] . "</td><td>" . $row['email'] . "</td><td>" . $row['role'] . "</td></tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3'>No users found</td></tr>";
                    }
                    echo "</table></div>";

                    // COLONNE DROITE : ACTIVITÉS RÉCENTES
                    echo "<div class='card' style='padding:20px;'>";
                    echo "<h3>Recent Activity</h3>";
                    if (mysqli_num_rows($result_activity) > 0) {
                        while ($act = mysqli_fetch_assoc($result_activity)) {
                            echo "<p>✅ <b>" . $act['fist_name'] . "</b> was added<br><small>" . date('d M') . "</small></p><hr>";
                        }
                    } else {
                        echo "<p>No activity</p>";
                    }
                    echo "</div>";

                    echo "</div>";
                }


                // ====== 1. USERS TABLEAU ======
                elseif ($page == 'users')  {
                    $search = trim($_GET['q'] ?? '');
                    $search_safe = mysqli_real_escape_string($connexion, $search);

                    echo "<div class='users-header'>";
                    echo "     <h1>👥 Users List</h1>";
                    echo "     <div class='users-actions'>";
                    echo "         <form method='GET' action='dashboard_admin.php' class='search-box'>";
                    echo "           <input type='hidden' name='page' value='users'>";
                    echo "           <input class='search-input' type='text' name='q' placeholder='Rechercher un utilisateur...' value='" . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . "'>";
                    echo "           <button type='submit' class='search-btn'>🔍</button>";
                    echo "        </form>";
                    echo         '<button onclick="document.getElementById(\'addUserModal\').style.display=\'block\'" class="btn btn-add">+ Add User</button><br><br>';
                    echo "     </div>";
                    echo " </div>";

                    $sql = "SELECT id, fist_name, last_name, email, role FROM users";
                    if ($search !== '') {
                        $sql .= " WHERE fist_name LIKE '%$search_safe%' OR last_name LIKE '%$search_safe%' OR email LIKE '%$search_safe%' OR role LIKE '%$search_safe%'";
                    }
                    $sql .= " ORDER BY id DESC";
                    $result = mysqli_query($connexion, $sql);

                    // Message de suppression 
                    if (isset($_GET['deleted'])) {
                        echo '<div style= "background:#d4edda; color:#155724; padding:12px; border-raduis:8px; margin-bottom:15px; border:1px solid #c3e6cb;">
        ✅  User deleted successfully!
        </div>';
                    }
                    if ($search !== '') {
                        echo "<div style='margin: 0 0 12px 0; color: #475569; font-size: 14px;'>Résultats pour : <strong>" . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . "</strong></div>";
                    }

                    echo "<table>";
                    echo "<tr>
            <th>FIRST NAME</th>
            <th>LAST NAME</th>
            <th>EMAIL</th>
            <th>ROLE</th>
            <th>ACTIONS</th>
          </tr>";

                    if ($result && mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                        // Badge couleur selon le rôle
                        $badge_color = '#6c757d'; // gris par défaut
                        $role_nom = 'non defini';

                        if ($row['role'] == 'admin') {
                            $badge_color = '#dc3545'; // rouge
                        } elseif ($row['role'] == 'projectlead') { // SANS ESPACE !
                            $badge_color = '#fd7e14'; // orange
                            $role_nom = 'Project Lead'; // on affiche avec espace pour le beau
                        } elseif ($row['role'] == 'member') {
                            $badge_color = '#007bff'; // bleu
                        }


                        echo "<tr>
                <td>" . $row['fist_name'] . "</td>
                <td>" . $row['last_name'] . "</td>
                <td>" . $row['email'] . "</td>
                <td><span style='background:$badge_color; color:white; padding:4px 10px; border-radius:12px; font-size:12px;'>" . $row['role'] . "</span></td>
                <td>
                    <a href='dashboard_admin.php?page=edit_user&id=" . $row['id'] . "' class='btn btn-edit'>✏️ Edit</a>
                    <a class='btn btn-delete' href='#' onclick=\"showTopAlert('dashboard_admin.php?page=users&delete_user=" . $row['id'] . "')\">🗑️Delete</a>
               </td>
               
             </tr>";
                    }
                    echo "</table>";
                }

                }

                // ====== EDIT USER ======
                if ($page == 'edit_user') {
                    $id = $_GET['id'];
                    $req = $connexion->query("SELECT * FROM users WHERE Id='$id'");
                    $user = $req->fetch_assoc();
                ?>
                    <style>
                        .edit-card {
                            max-width: 520px;
                            margin: 50px auto;
                            background: #ffffff;
                            padding: 35px 40px;
                            border-radius: 16px;
                            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
                            font-family: 'Segoe UI', Tahoma, sans-serif;
                        }

                        .edit-card h2 {
                            text-align: center;
                            color: #2c3e50;
                            margin-bottom: 30px;
                            font-size: 24px;
                            border-bottom: 3px solid #22c55e;
                            padding-bottom: 12px;
                        }

                        .edit-card label {
                            display: block;
                            font-weight: 600;
                            color: #444;
                            margin-bottom: 8px;
                            font-size: 14px;
                        }

                        .edit-card input[type="text"],
                        .edit-card input[type="email"],
                        .edit-card select {
                            width: 100%;
                            padding: 12px 14px;
                            border: 1.5px solid #ddd;
                            border-radius: 10px;
                            font-size: 15px;
                            margin-bottom: 22px;
                            transition: 0.3s;
                            box-sizing: border-box;
                        }

                        .edit-card input:focus,
                        .edit-card select:focus {
                            border-color: #22c55e;
                            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
                            outline: none;
                        }

                        .btn-box {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            margin-top: 10px;
                        }

                        .btn-box button {
                            background: linear-gradient(135deg, #22c55e, #16a34a);
                            color: white;
                            padding: 12px 28px;
                            border: none;
                            border-radius: 10px;
                            font-weight: 600;
                            cursor: pointer;
                            transition: 0.3s;
                        }

                        .btn-box button:hover {
                            transform: translateY(-2px);
                            box-shadow: 0 6px 18px rgba(34, 197, 94, 0.3);
                        }

                        .btn-box a {
                            background: #f1f5f9;
                            color: #475569;
                            padding: 12px 28px;
                            border-radius: 10px;
                            text-decoration: none;
                            font-weight: 600;
                            transition: 0.3s;
                        }

                        .btn-box a:hover {
                            background: #e2e8f0;
                        }
                    </style>

                    <div class="edit-card">
                        <h2>✏️ Modify User</h2>
                        <form action="update.php" method="POST">
                            <input type="hidden" name="id" value="<?php echo $user['Id']; ?>">

                            <label>First Name</label>
                            <input type="text" name="fist_name" value="<?php echo $user['fist_name']; ?>" required>

                            <label>Last Name</label>
                            <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" required>

                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo $user['email']; ?>" required>

                            <label>Role</label>
                            <select name="role">
                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="projectlead" <?php echo $user['role'] == 'projectlead' ? 'selected' : ''; ?>>Project Lead</option>
                                <option value="member" <?php echo $user['role'] == 'member' ? 'selected' : ''; ?>>Member</option>
                            </select>

                            <div class="btn-box">
                                <a href="dashboard_admin.php?page=users">Cancel</a>
                                <button type="submit" name="update_user">Save Changes</button>
                            </div>
                        </form>
                    </div>
                <?php
                }


                // ====== 2. PROJETS ======

                elseif ($page == 'projets') {

                    $projects = mysqli_query($connexion, "SELECT p.*, CONCAT(u.fist_name, '', u.last_name) as chef_name FROM project p LEFT JOIN users u on p.id_users = u.id ORDER BY p.Id DESC");




                    // RÉCUPÉRER LES PROJETS AVEC LE NOM DU CHEF
                    $projects = mysqli_query(
                        $connexion,
                        "SELECT p.*, CONCAT(u.fist_name, ' ', u.last_name) as chef_name 
         FROM project p 
         LEFT JOIN users u ON p.id_users = u.id 
         ORDER BY p.id DESC"
                    );

                    // RÉCUPÉRER LA LISTE DES USERS POUR LE SELECT
                    $users = mysqli_query($connexion, "SELECT id, fist_name, last_name FROM users ORDER BY fist_name");
                ?>

                    <style>
                        .btn-danger {
                            background: #dc3545;
                            color: white;
                            border: none;
                            padding: 5px 10px;
                            border-radius: 5px;
                            cursor: pointer;
                            font-size: 12px;
                            text-decoration: none;
                        }

                        .card {
                            background: white;
                            padding: 20px;
                            border-radius: 10px;
                            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
                        }

                        .table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-top: 15px;
                        }

                        .table th {
                            background: #0d6efd;
                            color: white;
                            padding: 12px;
                        }

                        .table td {
                            padding: 12px;
                            border-bottom: 1px solid #ddd;
                        }

                        .status-badge {
                            display: inline-block;
                            padding: 5px 10px;
                            border-radius: 15px;
                            font-size: 12px;
                            color: white;
                            line-height: 1.2;
                        }

                        .badge-success {
                            background: #198754;
                        }

                        .badge-warning {
                            background: #ffc107;
                            color: black;
                        }

                        .badge-secondary {
                            background: #6c757d;
                        }

                        .badge-info {
                            background: #0dcaf0;
                            color: #000;
                        }

                        #addModal {
                            display: none;
                            position: fixed;
                            z-index: 1000;
                            left: 0;
                            top: 0;
                            width: 100%;
                            height: 100%;
                            background: rgba(0, 0, 0, 0.5);
                        }

                        .modal-content {
                            background: white;
                            margin: 5% auto;
                            padding: 20px;
                            border-radius: 10px;
                            width: 500px;
                        }

                        .form-control {
                            width: 100%;
                            padding: 10px;
                            margin-bottom: 10px;
                            border: 1px solid #ccc;
                            border-radius: 5px;
                        }
                    </style>

                    <h1>📁 Project List</h1>
                    <div class="card">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Project Name</th>
                                    <th>Description</th>
                                    <th>Projet Lead</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($projects && mysqli_num_rows($projects) > 0) {
                                    while ($p = mysqli_fetch_assoc($projects)) {
                                        $status_value = isset($p['statut']) ? $p['statut'] : 'planned';
                                        $badge = ($status_value == 'completed') ? 'badge-success' : (($status_value == 'in_progress') ? 'badge-warning' : (($status_value == 'pending') ? 'badge-info' : 'badge-secondary'));
                                        echo "<tr>
                        <td><b>{$p['name']}</b></td>
                        <td>{$p['description']}</td>
                        <td>👤 " . ($p['chef_name'] ? $p['chef_name'] : '<i>Non assigné</i>') . "</td>
                        <td>" . date('d/m/Y', strtotime($p['start_date'])) . "</td>
                        <td>" . date('d/m/Y', strtotime($p['end_date'])) . "</td>
                        <td><span class='status-badge $badge'>$status_value</span></td>
                    </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='8' style='text-align:center;'>No project found</td></tr>";
                                } ?>
                            </tbody>
                        </table>
                    </div>

                <?php
                }

                // ====== 4. STATS ======
                elseif ($page == 'stats') {
                    // 1. COMPTER LES USERS
                    $total_users = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users"))['total'];
                    $total_admin = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users WHERE role='Admin'"))['total'];
                    $total_chef = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users WHERE role='projectlead'"))['total'];
                    $total_membre = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM users WHERE role='member'"))['total'];

                    // 2. COMPTER LES PROJETS - 
                    $total_projets = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM project"))['total'];
                    $projets_en_cours = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM project WHERE statut='in_progress'"))['total'];
                    $projets_termines = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM project WHERE statut='completed'"))['total'];
                    $projets_termines = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM project WHERE statut='pending'"))['total'];
                    $projets_planifies = mysqli_fetch_assoc(mysqli_query($connexion, "SELECT COUNT(*) as total FROM project WHERE statut='planned'"))['total'];
                ?>

                    <style>
                        .stat-grid {
                            display: grid;
                            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                            gap: 20px;
                            margin-top: 20px;
                        }

                        .stat-card {
                            background: white;
                            padding: 20px;
                            border-radius: 12px;
                            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                            border-left: 4px solid #4F46E5;
                        }

                        .stat-card h3 {
                            margin: 0;
                            color: #6B7280;
                            font-size: 14px;
                            font-weight: 500;
                        }

                        .stat-card p {
                            margin: 10px 0 0 0;
                            font-size: 32px;
                            font-weight: 700;
                            color: #111827;
                        }
                    </style>

                    <h1>📊 Statistics</h1>

                    <h2>👥 Users</h2>
                    <div class="stat-grid">
                        <div class="stat-card">
                            <h3>Total User</h3>
                            <p><?php echo $total_users; ?></p>
                        </div>
                        <div class="stat-card" style="border-color:#EF4444;">
                            <h3>Admin</h3>
                            <p><?php echo $total_admin; ?></p>
                        </div>
                        <div class="stat-card" style="border-color:#F59E0B;">
                            <h3>project lead</h3>
                            <p><?php echo   $total_chef; ?></p>
                        </div>
                        <div class="stat-card" style="border-color:#10B981;">
                            <h3>Member</h3>
                            <p><?php echo  $total_membre; ?></p>
                        </div>
                    </div>

                    <h2 style="margin-top:40px;">🏗️ Projects</h2>
                    <div class="stat-grid">
                        <div class="stat-card">
                            <h3>Total Project</h3>
                            <p><?php echo $total_projets; ?></p>
                        </div>
                        <div class="stat-card" style="border-color:#3B82F6;">
                            <h3>Ongoing</h3>
                            <p><?php echo $projets_en_cours; ?></p>
                        </div>
                        <div class="stat-card" style="border-color:#10B981;">
                            <h3>Completed</h3>
                            <p><?php echo $projets_termines; ?></p>
                        </div>
                    </div>

                    <?php if ($total_projets == 0) { ?>
                        <div style="background:#FEF3C7; color:#92400E; padding:15px; border-radius:8px; margin-top:20px;">
                            ⚠️ La table `projets` n'existe pas encore. On va la créer à l'étape suivante.
                        </div>
                    <?php } ?>
                <?php
                }

                // ====== 5. PARAMETRES ======  //
                elseif ($page == 'parametres') {
                    if (!$current_user || strtolower($current_user['role']) !== 'admin') {
                        echo "<div class='alert alert-danger'>❌ Access denied. Admin only.</div>";
                        exit();
                    }

                    $errors = [];
                    if (isset($_POST['save_settings'])) {
                        $app_name = trim($_POST['app_name'] ?? '');
                        $admin_email = trim($_POST['admin_email'] ?? '');

                        if ($app_name === '') {
                            $errors[] = "Le nom de l'application est requis.";
                        }
                        if ($admin_email === '' || !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "L'adresse email admin n'est pas valide.";
                        }

                        if (empty($errors)) {
                            $settings = [
                                'app_name' => $app_name,
                                'admin_email' => $admin_email,
                            ];
                            file_put_contents($settings_file, "<?php\nreturn " . var_export($settings, true) . ";\n");
                            $APP_NAME = $app_name;
                            $ADMIN_EMAIL = $admin_email;
                            echo "<div class='alert alert-success'>✅ Paramètres sauvegardés.</div>";
                        } else {
                            echo "<div class='alert alert-danger'>" . implode('<br>', array_map('htmlspecialchars', $errors)) . "</div>";
                        }
                    }
                ?>
                    <style>
                        .card {
                            background: white;
                            padding: 25px;
                            border-radius: 12px;
                            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
                            margin-top: 20px;
                            max-width: 600px;
                        }

                        .form-group {
                            margin-bottom: 20px;
                        }

                        .form-group label {
                            display: block;
                            font-weight: 600;
                            margin-bottom: 8px;
                            color: #374151;
                        }

                        .form-control {
                            width: 100%;
                            padding: 10px;
                            margin-bottom: 10px;
                            border: 1px solid #D1D5DB;
                            border-radius: 8px;
                            font-size: 15px;
                        }

                        .btn-add {
                            background: #10B981;
                            color: white;
                            padding: 10px 20px;
                            border: none;
                            border-radius: 8px;
                            cursor: pointer;
                            font-weight: 600;
                        }

                        .alert {
                            padding: 12px 16px;
                            border-radius: 8px;
                            margin-bottom: 20px;
                        }

                        .alert-success {
                            background: #D1FAE5;
                            color: #065F46;
                        }

                        .alert-danger {
                            background: #FEE2E2;
                            color: #991B1B;
                        }
                    </style>

                    <h1>⚙️ Application Settings</h1>

                    <div class="card">
                        <h3 style="margin-top:0;">General Information</h2>
                            <form method="POST">
                                <div class="form-group">
                                    <label>Application Name</label>
                                    <input type="text" name="app_name" class="form-control" value="<?php echo htmlspecialchars($APP_NAME); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Admin Email</label>
                                    <input type="email" name="admin_email" class="form-control" value="<?php echo htmlspecialchars($ADMIN_EMAIL); ?>" required>
                                </div>
                                <button type="submit" name="save_settings" class="btn-add">Save Changes</button>
                            </form>
                    </div>
                <?php
                }
                ?>
            </div>
            <!-- ICI c'est  LE MODAL -->
            <div id="addUserModal" style=" display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; overflow-y: auto; background:rgba(0,0,0,0.5);" onclick="fermerModal (event)">
                <div style="background:white; margin:10% auto; overflow-y: auto; padding:30px; border-radius:15px; width:400px;">
                    <span onclick="document.getElementById('addUserModal').style.display='none'" style="float:right; font-size:28px; cursor:pointer;">&times;</span>
                    <h2 style="color:#007BFF;">➕ New User</h2>
                    <form action="add_user.php" method="POST">
                        <label>First Name</label>
                        <input type="text" name="fist_name" required style="width:100%; padding:6px 8px; margin:5px 0; border-radius:8px;">
                        <label>Last Name</label>
                        <input type="text" name="last_name" required style="width:100%; padding:6px 8px; margin:5px 0; border-radius:8px;">
                        <label>Email</label>
                        <input type="email" name="email" required autocomplete="new_email" style="width:100%; padding:6px 8px; margin:5px 0; border-radius:8px;">
                        <label>Role</label>
                        <select name="role" required style="width:100%; padding:10px; margin:8px 0 20px 0; border-radius:8px;">
                            <option value="admin">Admin</option>
                            <option value="projectlead">Projet Lead</option>
                            <option value="member">Member</option>
                        </select>
                        <label>Password</label>
                        <input type="password" name="password" required style="width:100%; padding:10px; margin:8px 0; border-radius:8px;">
                        <button type="submit" name="save_user" class="btn btn-add" style="width:100%;">💾 Save User</button>
                    </form>
                </div>
            </div>
            <Script>
                function fermerModal(event) {
                    if (event.target.id === 'addUserModal') {
                        document.getElementById('addUserModal').style.display = 'none';
                    }
                }
            </Script>

</body>
<script>
    setTimeout(function() {
        if (window.location.search.includes('deleted=1')) {
            window.history.replaceState({}, document.title, window.location.pathname + "?page=users");
        }
    }, 3000); //3000ms = 3 secondes
</script>
<script>
    let urlToDelete = "";

    function showTopAlert(url) {
        urlToDelete = url;
        document.getElementById('topAlertText').textContent = "Delete this user ?";
        document.getElementById('topAlert').style.display = 'block';
    }

    document.getElementById('btnConfirm').onclick = function() {
        if (urlToDelete) {
            window.location.href = urlToDelete;
        }
        hideAlert();
    }

    function hideAlert() {
        document.getElementById('topAlert').style.display = "none";
    }
</script>

</html>
<?php mysqli_close($connexion);
