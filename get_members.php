<?php
include 'connexiondb.php';

function get_member_table($connexion) {
    $candidate_tables = ['project_members', 'projets_membre'];
    foreach ($candidate_tables as $table) {
        $res = mysqli_query($connexion, "SHOW TABLES LIKE '" . mysqli_real_escape_string($connexion, $table) . "'");
        if ($res && mysqli_num_rows($res) > 0) {
            return $table;
        }
    }
    return 'project_members';
}

$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;
$member_table = get_member_table($connexion);

if ($project_id > 0) {
    $query = "SELECT u.Id, u.fist_name, u.last_name, u.email
              FROM users u
              JOIN $member_table pm ON u.Id = pm.Id_users
              WHERE pm.Id_project = $project_id
              ORDER BY u.last_name, u.fist_name";
    $result = mysqli_query($connexion, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "<ul class='list-group'>";
        while ($m = mysqli_fetch_assoc($result)) {
            $full_name = trim($m['fist_name'] . ' ' . $m['last_name']);
            echo "<li class='list-group-item d-flex justify-content-between align-items-center'>"
                . "<span>" . htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') . " <small>" . htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') . "</small></span>"
                . "<form method='post' action='dashboard_chef.php?page=projets' class='m-0'>"
                . "<input type='hidden' name='project_id' value='$project_id'>"
                . "<input type='hidden' name='member_id' value='{$m['Id']}'>"
                . "<button type='submit' name='remove_member' class='btn btn-sm btn-outline-danger'>Remove</button>"
                . "</form>"
                . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p class='text-muted'>No members yet</p>";
    }
} else {
    echo "<p class='text-muted'>No project selected</p>";
}
?>