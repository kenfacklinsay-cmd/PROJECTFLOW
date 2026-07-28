<?php
session_start();
include "connexiondb.php";

function get_member_table($connexion)
{
    $candidate_tables = ['project_members', 'projets_membre'];
    foreach ($candidate_tables as $table) {
        $res = mysqli_query($connexion, "SHOW TABLES LIKE '" . mysqli_real_escape_string($connexion, $table) . "'");
        if ($res && mysqli_num_rows($res) > 0) {
            return $table;
        }
    }
    return 'project_members';
}


if (empty($_SESSION['user_id']) || empty($_SESSION['role']) || $_SESSION['role'] !== 'projectlead') {
    header("Location: connexion.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$current_user = null;
$result = mysqli_query($connexion, "SELECT Id, fist_name, last_name, email, role FROM users WHERE Id = $user_id LIMIT 1");
if ($result && mysqli_num_rows($result) === 1) {
    $current_user = mysqli_fetch_assoc($result);
} else {
    header("Location: connexion.php");
    exit();
}

$member_table = get_member_table($connexion);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_member'])) {
    $project_id = intval($_POST['project_id'] ?? 0);
    $member_user_id = intval($_POST['user_id'] ?? 0);

    if ($project_id > 0 && $member_user_id > 0) {
        $project_check = mysqli_query($connexion, "SELECT Id FROM project WHERE Id = $project_id AND id_users = $user_id LIMIT 1");
        if ($project_check && mysqli_num_rows($project_check) === 1) {
            $check = mysqli_query($connexion, "SELECT * FROM $member_table WHERE Id_project = $project_id AND Id_users = $member_user_id");
            if ($check && mysqli_num_rows($check) === 0) {
                mysqli_query($connexion, "INSERT INTO $member_table(Id_project, Id_users) VALUES($project_id, $member_user_id)");
                $alert = 'Membre ajouté avec succès.';
                $alert_type = 'success';
            } else {
                $alert = 'Ce membre est déjà associé à ce projet.';
                $alert_type = 'warning';
            }
        } else {
            $alert = 'Projet introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    } else {
        $alert = 'Veuillez sélectionner un projet et un membre.';
        $alert_type = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_member'])) {
    $project_id = intval($_POST['project_id'] ?? 0);
    $member_id = intval($_POST['member_id'] ?? 0);

    if ($project_id > 0 && $member_id > 0) {
        $project_check = mysqli_query($connexion, "SELECT Id FROM project WHERE Id = $project_id AND id_users = $user_id LIMIT 1");
        if ($project_check && mysqli_num_rows($project_check) === 1) {
            mysqli_query($connexion, "DELETE FROM $member_table WHERE Id_project = $project_id AND Id_users = $member_id");
            $alert = 'Membre supprimé du projet.';
            $alert_type = 'success';
        } else {
            $alert = 'Projet introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    } else {
        $alert = 'Impossible de supprimer ce membre.';
        $alert_type = 'danger';
    }
}

function h($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function get_task_status_label($status)
{
    $status = strtolower(trim((string) $status));
    $labels = [
        'planned' => 'Planifié',
        'in_progress' => 'En cours',
        'pending' => 'En attente',
        'completed' => 'Terminé',
        'attente' => 'En attente',
        'encours' => 'En cours',
        'terminee' => 'Terminé',
    ];
    return $labels[$status] ?? ucfirst($status);
}

function get_task_status_class($status)
{
    $status = strtolower(trim((string) $status));
    if (in_array($status, ['completed', 'terminee', 'termine'], true)) {
        return 'bg-success text-white';
    }
    if (in_array($status, ['in_progress', 'encours'], true)) {
        return 'bg-warning text-dark';
    }
    if (in_array($status, ['pending', 'attente'], true)) {
        return 'bg-info text-dark';
    }
    return 'bg-secondary text-white';
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$alert = '';
$alert_type = 'success';

// ===== Actions: delete / save edit =====
if (isset($_GET['delete_project'])) {
    $del_id = intval($_GET['delete_project']);
    if ($del_id > 0) {
        $sql = "DELETE FROM project WHERE Id = $del_id AND id_users = $user_id";
        if (mysqli_query($connexion, $sql)) {
            header("Location: dashboard_chef.php?page=projets&success=project_deleted");
            exit();
        } else {
            $alert = 'Erreur suppression: ' . h(mysqli_error($connexion));
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_project'])) {
    $name = trim(mysqli_real_escape_string($connexion, $_POST['name'] ?? ''));
    $desc = trim(mysqli_real_escape_string($connexion, $_POST['description'] ?? ''));
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $statut = 'planned';

    if ($name === '') {
        $alert = 'Le nom du projet est obligatoire.';
        $alert_type = 'danger';
    } else {
        $sql = "INSERT INTO project (name, description, start_date, end_date, statut, id_users)
                VALUES ('$name', '$desc', '$start_date', '$end_date', '$statut', $user_id)";
        if (mysqli_query($connexion, $sql)) {
            header("Location: dashboard_chef.php?page=projets&success=project_added");
            exit();
        } else {
            $alert = 'Erreur création projet: ' . h(mysqli_error($connexion));
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_project'])) {
    $project_id = intval($_POST['project_id'] ?? 0);
    $name = trim(mysqli_real_escape_string($connexion, $_POST['name'] ?? ''));
    $desc = trim(mysqli_real_escape_string($connexion, $_POST['description'] ?? ''));
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $statut = trim(mysqli_real_escape_string($connexion, $_POST['statut'] ?? 'planned'));
    $allowed_statuses = ['planned', 'in_progress', 'pending', 'completed'];

    if ($project_id <= 0 || $name === '') {
        $alert = 'Le projet et son nom sont obligatoires.';
        $alert_type = 'danger';
    } elseif (!in_array($statut, $allowed_statuses, true)) {
        $alert = 'Statut invalide.';
        $alert_type = 'danger';
    } else {
        $check_project = mysqli_query($connexion, "SELECT Id FROM project WHERE Id = $project_id AND id_users = $user_id LIMIT 1");
        if ($check_project && mysqli_num_rows($check_project) === 1) {
            $sql = "UPDATE project
                    SET name = '$name', description = '$desc', start_date = '$start_date', end_date = '$end_date', statut = '$statut'
                    WHERE Id = $project_id AND id_users = $user_id";
            if (mysqli_query($connexion, $sql)) {
                header("Location: dashboard_chef.php?page=projets&success=project_updated");
                exit();
            } else {
                $alert = 'Erreur modification projet: ' . h(mysqli_error($connexion));
                $alert_type = 'danger';
            }
        } else {
            $alert = 'Projet introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $name = trim(mysqli_real_escape_string($connexion, $_POST['name'] ?? ''));
    $desc = trim(mysqli_real_escape_string($connexion, $_POST['description'] ?? ''));
    $id_project = intval($_POST['id_project'] ?? 0);
    $start_date = trim($_POST['start_date'] ?? '');
    $status = 'planned';
    $duration_value = max(1, intval($_POST['duration_value'] ?? 1));
    $duration_unit = strtolower(trim(mysqli_real_escape_string($connexion, $_POST['duration_unit'] ?? 'day')));
    $allowed_units = ['hour', 'day', 'week', 'month'];
    $duration_unit = in_array($duration_unit, $allowed_units, true) ? $duration_unit : 'day';
    $assigned_to = intval($_POST['assigned_to_user_id'] ?? 0);

    if ($name === '' || $id_project <= 0) {
        $alert = 'Le nom de la tâche et le projet sont obligatoires.';
        $alert_type = 'danger';
    } else {
        $check_project = mysqli_query($connexion, "SELECT Id FROM project WHERE Id = $id_project AND id_users = $user_id LIMIT 1");
        if ($check_project && mysqli_num_rows($check_project) === 1) {
            if ($assigned_to > 0) {
                $member_check = mysqli_query($connexion, "SELECT 1 FROM $member_table WHERE Id_project = $id_project AND Id_users = $assigned_to LIMIT 1");
                if (!$member_check || mysqli_num_rows($member_check) === 0) {
                    $alert = 'Le membre sélectionné ne participe pas à ce projet.';
                    $alert_type = 'danger';
                }
            }

            if ($alert === '') {
                $assigned_sql = $assigned_to > 0 ? $assigned_to : 'NULL';
                $sql = "INSERT INTO task (title, description, id_project, creation_date, end_date, statut, id_users, duration_value, duration_unit, assigned_to_user_id)
                        VALUES ('$name', '$desc', $id_project, '$start_date', '$start_date', '$status', $user_id, $duration_value, '$duration_unit', $assigned_sql)";
                if (mysqli_query($connexion, $sql)) {
                    header("Location: dashboard_chef.php?page=taches&success=task_added");
                    exit();
                } else {
                    $alert = 'Erreur création tâche: ' . h(mysqli_error($connexion));
                    $alert_type = 'danger';
                }
            }
        } else {
            $alert = 'Projet introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $status = trim(mysqli_real_escape_string($connexion, $_POST['status'] ?? 'planned'));
    $assigned_to = intval($_POST['assigned_to_user_id'] ?? 0);
    $allowed_statuses = ['planned', 'in_progress', 'pending', 'completed'];

    if ($task_id <= 0 || !in_array($status, $allowed_statuses, true)) {
        $alert = 'Impossible de mettre à jour la tâche.';
        $alert_type = 'danger';
    } else {
        $task_check = mysqli_query($connexion, "SELECT t.Id_project FROM task t JOIN project p ON t.Id_project = p.Id WHERE t.Id = $task_id AND p.id_users = $user_id LIMIT 1");
        if ($task_check && mysqli_num_rows($task_check) === 1) {
            $task_data = mysqli_fetch_assoc($task_check);
            $project_id = intval($task_data['Id_project']);
            if ($assigned_to > 0) {
                $member_check = mysqli_query($connexion, "SELECT 1 FROM $member_table WHERE Id_project = $project_id AND Id_users = $assigned_to LIMIT 1");
                if (!$member_check || mysqli_num_rows($member_check) === 0) {
                    $alert = 'Le membre sélectionné ne participe pas à ce projet.';
                    $alert_type = 'danger';
                }
            }

            if ($alert === '') {
                $assigned_sql = $assigned_to > 0 ? $assigned_to : 'NULL';
                $sql = "UPDATE task SET statut = '$status', assigned_to_user_id = $assigned_sql WHERE Id = $task_id";
                if (mysqli_query($connexion, $sql)) {
                    header("Location: dashboard_chef.php?page=taches&success=task_updated");
                    exit();
                } else {
                    $alert = 'Erreur modification tâche: ' . h(mysqli_error($connexion));
                    $alert_type = 'danger';
                }
            }
        } else {
            $alert = 'Tâche introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_task'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $title = trim(mysqli_real_escape_string($connexion, $_POST['title'] ?? ''));
    $description = trim(mysqli_real_escape_string($connexion, $_POST['description'] ?? ''));
    $start_date = trim($_POST['start_date'] ?? '');
    $duration_value = max(1, intval($_POST['duration_value'] ?? 1));
    $duration_unit = strtolower(trim(mysqli_real_escape_string($connexion, $_POST['duration_unit'] ?? 'day')));
    $allowed_units = ['hour', 'day', 'week', 'month'];
    $duration_unit = in_array($duration_unit, $allowed_units, true) ? $duration_unit : 'day';
    $status = trim(mysqli_real_escape_string($connexion, $_POST['status'] ?? 'planned'));
    $assigned_to = intval($_POST['assigned_to_user_id'] ?? 0);
    $allowed_statuses = ['planned', 'in_progress', 'pending', 'completed'];

    if ($task_id <= 0 || $title === '') {
        $alert = 'Le titre de la tâche est obligatoire.';
        $alert_type = 'danger';
    } elseif (!in_array($status, $allowed_statuses, true)) {
        $alert = 'Statut invalide.';
        $alert_type = 'danger';
    } else {
        $task_check = mysqli_query($connexion, "SELECT t.Id_project FROM task t JOIN project p ON t.Id_project = p.Id WHERE t.Id = $task_id AND p.id_users = $user_id LIMIT 1");
        if ($task_check && mysqli_num_rows($task_check) === 1) {
            $task_data = mysqli_fetch_assoc($task_check);
            $project_id = intval($task_data['Id_project']);
            if ($assigned_to > 0) {
                $member_check = mysqli_query($connexion, "SELECT 1 FROM $member_table WHERE Id_project = $project_id AND Id_users = $assigned_to LIMIT 1");
                if (!$member_check || mysqli_num_rows($member_check) === 0) {
                    $alert = 'Le membre sélectionné ne participe pas à ce projet.';
                    $alert_type = 'danger';
                }
            }

            if ($alert === '') {
                $assigned_sql = $assigned_to > 0 ? $assigned_to : 'NULL';
                $sql = "UPDATE task
                        SET title = '$title', description = '$description', creation_date = '$start_date', end_date = '$start_date', statut = '$status', duration_value = $duration_value, duration_unit = '$duration_unit', assigned_to_user_id = $assigned_sql
                        WHERE Id = $task_id";
                if (mysqli_query($connexion, $sql)) {
                    header("Location: dashboard_chef.php?page=taches&success=task_updated");
                    exit();
                } else {
                    $alert = 'Erreur modification tâche: ' . h(mysqli_error($connexion));
                    $alert_type = 'danger';
                }
            }
        } else {
            $alert = 'Tâche introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $status = trim(mysqli_real_escape_string($connexion, $_POST['status'] ?? 'planned'));
    $assigned_to = intval($_POST['assigned_to_user_id'] ?? 0);
    $allowed_statuses = ['planned', 'in_progress', 'pending', 'completed'];

    if ($task_id <= 0 || !in_array($status, $allowed_statuses, true)) {
        $alert = 'Impossible de mettre à jour la tâche.';
        $alert_type = 'danger';
    } else {
        $task_check = mysqli_query($connexion, "SELECT t.Id_project FROM task t JOIN project p ON t.Id_project = p.Id WHERE t.Id = $task_id AND p.id_users = $user_id LIMIT 1");
        if ($task_check && mysqli_num_rows($task_check) === 1) {
            $task_data = mysqli_fetch_assoc($task_check);
            $project_id = intval($task_data['Id_project']);
            if ($assigned_to > 0) {
                $member_check = mysqli_query($connexion, "SELECT 1 FROM $member_table WHERE Id_project = $project_id AND Id_users = $assigned_to LIMIT 1");
                if (!$member_check || mysqli_num_rows($member_check) === 0) {
                    $alert = 'Le membre sélectionné ne participe pas à ce projet.';
                    $alert_type = 'danger';
                }
            }

            if ($alert === '') {
                $assigned_sql = $assigned_to > 0 ? $assigned_to : 'NULL';
                $sql = "UPDATE task SET statut = '$status', assigned_to_user_id = $assigned_sql WHERE Id = $task_id";
                if (mysqli_query($connexion, $sql)) {
                    header("Location: dashboard_chef.php?page=taches&success=task_updated");
                    exit();
                } else {
                    $alert = 'Erreur modification tâche: ' . h(mysqli_error($connexion));
                    $alert_type = 'danger';
                }
            }
        } else {
            $alert = 'Tâche introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}

if (isset($_GET['delete_task'])) {
    $task_id = intval($_GET['delete_task']);
    if ($task_id > 0) {
        $sql = "DELETE FROM task WHERE Id = $task_id AND id_users = $user_id";
        if (mysqli_query($connexion, $sql)) {
            header("Location: dashboard_chef.php?page=taches&success=task_deleted");
            exit();
        } else {
            $alert = 'Erreur suppression tâche: ' . h(mysqli_error($connexion));
            $alert_type = 'danger';
        }
    }
}

$edit_task = null;
if ($page === 'taches' && isset($_GET['edit_task'])) {
    $edit_task_id = intval($_GET['edit_task']);
    if ($edit_task_id > 0) {
        $edit_query = mysqli_query($connexion, "SELECT t.*, p.Id AS project_id, p.name AS project_name FROM task t JOIN project p ON t.Id_project = p.Id WHERE t.Id = $edit_task_id AND p.id_users = $user_id LIMIT 1");
        if ($edit_query && mysqli_num_rows($edit_query) === 1) {
            $edit_task = mysqli_fetch_assoc($edit_query);
        }
    }
}

// show alerts from query params
if (isset($_GET['success'])) {
    $s = $_GET['success'];
    if ($s === 'project_added') {
        $alert = 'Projet ajouté avec succès.';
        $alert_type = 'success';
    }
    if ($s === 'project_deleted') {
        $alert = 'Projet supprimé.';
        $alert_type = 'success';
    }
    if ($s === 'project_updated') {
        $alert = 'Projet modifié.';
        $alert_type = 'success';
    }
    if ($s === 'task_added') {
        $alert = 'Tâche ajoutée avec succès.';
        $alert_type = 'success';
    }
    if ($s === 'task_deleted') {
        $alert = 'Tâche supprimée.';
        $alert_type = 'success';
    }
    if ($s === 'task_updated') {
        $alert = 'Tâche mise à jour.';
        $alert_type = 'success';
    }
}
if (isset($_GET['error'])) {
    $alert = h($_GET['error']);
    $alert_type = 'danger';
}

// counts
$result = mysqli_query($connexion, "SELECT COUNT(Id) AS c FROM project WHERE id_users = $user_id");
$nb_projets = $result ? intval(mysqli_fetch_assoc($result)['c']) : 0;
$result = mysqli_query($connexion, "SELECT COUNT(Id) AS c FROM task WHERE id_users = $user_id");
$nb_taches = $result ? intval(mysqli_fetch_assoc($result)['c']) : 0;

// if edit requested, load project for modal
$edit_project = null;
if ($page === 'projets' && isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    if ($edit_id > 0) {
        $r = mysqli_query($connexion, "SELECT * FROM project WHERE Id = $edit_id AND id_users = $user_id LIMIT 1");
        if ($r && mysqli_num_rows($r) === 1) {
            $edit_project = mysqli_fetch_assoc($r);
        } else {
            $alert = 'Projet introuvable ou accès refusé.';
            $alert_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Chef de Projet | ProjectFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script scr="https://cdn.jsdelivr.net/nom/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #eef2f7;
            margin: 0
        }

        .sidebar {
            width: 250px;
            background: #0d6efd;
            color: #fff;
            position: fixed;
            height: 100vh;
            padding: 22px
        }

        .sidebar h3 {
            margin-bottom: 20px
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            display: block;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 8px
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: #084298
        }

        .content {
            margin-left: 270px;
            padding: 28px
        }

        .card-box {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            margin-bottom: 18px
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px
        }

        .stat-card {
            padding: 18px;
            border-radius: 12px;
            color: #fff
        }

        .blue {
            background: #0d6efd
        }

        .green {
            background: #198754
        }

        .amber {
            background: #ffc107;
            color: #212529
        }

        .gray {
            background: #6c757d
        }

        .btn-edit {
            background: #007bff;
            color: #fff;
            border: none;
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none;
        }

        .btn-delete {
            background: #dc3545;
            color: #fff;
            border: none;
            padding: 6px 10px;
            border-radius: 8px;
            text-decoration: none;
        }

        .badge-status {
            padding: 6px 10px;
            border-radius: 12px;
            display: inline-block;
            font-weight: 600
        }

        .task-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px
        }

        .task-title {
            font-weight: 700;
            margin-bottom: 6px
        }

        .task-meta {
            color: #64748b;
            font-size: 13px
        }

        .task-description {
            margin-top: 6px;
            padding: 8px 10px;
            border-left: 3px solid #0d6efd;
            background: #f8fbff;
            border-radius: 6px;
            color: #334155;
            font-size: 13px;
            max-width: 320px
        }

        .task-actions {
            white-space: nowrap
        }

        .task-actions a {
            text-decoration: none;
            margin-right: 6px;
            display: inline-block
        }

        .task-actions .btn-action {
            padding: 5px 8px;
            border-radius: 8px;
            font-size: 12px;
            border: none;
            line-height: 1.2
        }

        .task-inline-form {
            display: flex;
            align-items: center;
            gap: 6px
        }

        .task-inline-form .form-select-sm {
            min-width: 120px;
            font-size: 12px;
            padding: 4px 8px
        }

        .task-status-cell {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px
        }

        .task-actions .btn-edit {
            background: #0d6efd;
            color: #fff
        }

        .task-actions .btn-delete {
            background: #dc3545;
            color: #fff
        }

        .table td,
        .table th {
            vertical-align: top
        }

        .table-responsive {
            overflow-x: auto
        }

        .table .form-select-sm {
            min-width: 120px;
            font-size: 12px;
            padding: 4px 8px
        }

        .table .btn-outline-primary {
            padding: 5px 8px;
            font-size: 12px;
            line-height: 1.2
        }

        .modal-panel {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            align-items: center;
            justify-content: center;
            z-index: 1000
        }

        .modal-panel.active {
            display: flex
        }

        .modal-card {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            max-width: 600px;
            width: 100%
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

        .logo-header {
            height: 120px;
            /* on fixe seulement la hauteur */
            width: auto;
            /* la largeur s'adapte toute seule */
            object-fit: contain;
            /* pour ne pas déformer */
        }
    </style>
</head>

<body>
    <div id="topAlert" class="top-alert">
        <span id="topAlertText"> Delete this project ?</span>
        <button id="btnConfirm" class="btn-ok">Ok</button>
        <button onclick="hideAlert()" class="btn-cancel">Cancel</button>
    </div>
    <div class="sidebar">
        <div class="topbar-left">
            <div class="logo">
                <img src="asset/logo.png" alt="ProjectFlow" class="logo-header">
            </div>
        </div>
        <a href="?page=dashboard" class="<?php echo $page === 'dashboard' ? 'active' : '' ?>">🏠 Dashboard</a>
        <a href="?page=projets" class="<?php echo $page === 'projets' ? 'active' : '' ?>">📁 My Projects</a>
        <a href="?page=taches" class="<?php echo $page === 'taches' ? 'active' : '' ?>">✅ My Tasks</a>
        <a href="?page=nouvelle_tache" class="<?php echo $page === 'nouvelle_tache' ? 'active' : '' ?>">➕ New Task</a>
        <a href="deconnexion.php">🚪 Logout</a>
    </div>

    <div class="content">
        <?php if ($alert !== ''): ?>
            <div class="alert alert-<?php echo $alert_type === 'success' ? 'success' : 'danger' ?>"><?php echo h($alert) ?></div>
        <?php endif; ?>

        <?php if ($page === 'dashboard'): ?>
            <div class="card-box">
                <h2>🏠Dashboard Project Lead</h2>
                <p> Welcome, <?php echo h($current_user['fist_name'] . ' ' . $current_user['last_name']) ?>.</p>
            </div>
            <div class="card-grid">
                <div class="stat-card blue">
                    <h3><?php echo $nb_projets ?></h3>
                    <p>My projects</p>
                </div>
                <div class="stat-card amber">
                    <h3><?php echo $nb_taches ?></h3>
                    <p>My tasks</p>
                </div>
                <div class="stat-card gray">
                    <h3>ProjectLead</h3>
                    <p>Role</p>
                </div>
            </div>

        <?php elseif ($page === 'projets'): ?>
            <?php $projets = mysqli_query($connexion, "SELECT * FROM project WHERE id_users = $user_id ORDER BY Id DESC"); ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2>📁 My projects</h2>
                    <p> Project Management.</p>
                </div>
                <button class="btn btn-success" onclick="document.getElementById('projectModal').classList.add('active')">+ New project</button>
            </div>

            <div class="card-box">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th> Start Date </th>
                                <th> End Date </th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($projets && mysqli_num_rows($projets) > 0): ?>
                                <?php while ($p = mysqli_fetch_assoc($projets)): ?>
                                    <tr>
                                        <td><strong><?php echo h($p['name']) ?></strong></td>
                                        <td><?php echo nl2br(h($p['description'])) ?></td>
                                        <td><?php echo h($p['start_date']) ?></td>
                                        <td><?php echo h($p['end_date']) ?></td>
                                        <td>
                                            <span class="badge-status <?php echo $p['statut'] === 'Terminé' ? 'bg-success text-white' : 'bg-primary text-white' ?>">
                                                <?php echo h($p['statut']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2 flex-wrap">
                                                <button type="button" class="btn btn-sm btn-primary" onclick="viewMembers(<?php echo intval($p['Id']) ?>)">
                                                    👥 Members
                                                </button>
                                                <a class="btn-edit" href="?page=projets&edit_id=<?php echo intval($p['Id']) ?>">✏️Edit</a>
                                                <a class="btn-delete" href="#" onclick="showTopAlert('?page=projets&delete_project=<?php echo intval($p['Id']); ?>')">🗑️Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4"> No tasks found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- New project modal -->
            <div id="projectModal" class="modal-panel">
                <div class="modal-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4>➕ New project</h4>
                        <button class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('projectModal').classList.remove('active')">❌</button>
                    </div>
                    <form method="POST" action="dashboard_chef.php?page=projets">
                        <div class="mb-3">
                            <label class="form-label">Project name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label"> End Date</label><input type="date" name="end_date" class="form-control"></div>
                        </div>

                        <input type="hidden" name="statut" value="Planifié">

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('projectModal').classList.remove('active')">Cancel</button>
                            <button type="submit" name="add_project" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit project modal-->
            <div id="editProjectModal" class="modal-panel <?php echo $edit_project ? 'active' : '' ?>">
                <div class="modal-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4>✏️ Modify project</h4>
                        <a class="btn btn-sm btn-outline-secondary" href="dashboard_chef.php?page=projets">❌</a>
                    </div>
                    <?php if ($edit_project): ?>
                        <form method="POST" action="dashboard_chef.php?page=projets">
                            <input type="hidden" name="project_id" value="<?php echo intval($edit_project['Id']) ?>">
                            <div class="mb-3">
                                <label class="form-label">Name of project</label>
                                <input type="text" name="name" class="form-control" required value="<?php echo h($edit_project['name']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo h($edit_project['description']) ?></textarea>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="<?php echo h($edit_project['start_date']) ?>"></div>
                                <div class="col-md-6"><label class="form-label"> End Date</label><input type="date" name="end_date" class="form-control" value="<?php echo h($edit_project['end_date']) ?>"></div>
                            </div>
                            <div class="mb-3 mt-3">
                                <label class="form-label">Statut</label>
                                <select name="statut" class="form-select">
                                    <option value="Planned" <?php echo $edit_project['statut'] === 'Planned' ? 'selected' : '' ?>>Planned</option>
                                    <option value="InProgress" <?php echo $edit_project['statut'] === 'InProgress' ? 'selected' : '' ?>>InProgress</option>
                                    <option value="Pending" <?php echo $edit_project['statut'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Completed" <?php echo $edit_project['statut'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <a class="btn btn-secondary" href="dashboard_chef.php?page=projets">cancel</a>
                                <button type="submit" name="save_project" class="btn btn-primary">save</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger">No project found.</div>
                    <?php endif; ?>
                </div>
            </div>

        <?php elseif ($page === 'taches'): ?>
            <?php
            $taches = mysqli_query(
                $connexion,
                "SELECT t.*, p.name AS project_name, p.Id AS project_id
                     FROM task t
                     LEFT JOIN project p ON t.Id_project = p.Id
                     WHERE t.Id_users = $user_id
                     ORDER BY t.Id DESC"
            );
            ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>✅ My tasks</h2>
                    <p>Tasks created by you, with status and assignment.</p>
                </div>
                <a href="?page=nouvelle_tache" class="btn btn-success">+ New task</a>
            </div>
            <div class="card-box">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Task</th>
                                <th>Project</th>
                                <th>Duration</th>
                                <th>Start date</th>
                                <th>Status</th>
                                <th>Assignment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($taches && mysqli_num_rows($taches) > 0): while ($t = mysqli_fetch_assoc($taches)): ?>
                                    <?php
                                    $members_result = mysqli_query($connexion, "SELECT u.Id, u.fist_name, u.last_name FROM $member_table pm JOIN users u ON pm.Id_users = u.Id WHERE pm.Id_project = " . intval($t['project_id']) . " ORDER BY u.fist_name, u.last_name");
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="task-title"><?php echo h($t['title']) ?></div>
                                            <?php if (!empty($t['description'])): ?>
                                                <div class="task-description"><?php echo nl2br(h($t['description'])) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo h($t['project_name']) ?></td>
                                        <td><?php echo h(($t['duration_value'] > 0 ? $t['duration_value'] . ' ' . $t['duration_unit'] : 'Not defined')) ?></td>
                                        <td><?php echo h($t['creation_date']) ?></td>
                                        <td>
                                            <form method="POST" action="dashboard_chef.php?page=taches" class="task-inline-form">
                                                <input type="hidden" name="task_id" value="<?php echo intval($t['Id']) ?>">
                                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <option value="planned" <?php echo strtolower((string) $t['statut']) === 'planned' ? 'selected' : '' ?>>Planned</option>
                                                    <option value="in_progress" <?php echo strtolower((string) $t['statut']) === 'in_progress' ? 'selected' : '' ?>>In progress</option>
                                                    <option value="pending" <?php echo strtolower((string) $t['statut']) === 'pending' ? 'selected' : '' ?>>Pendind</option>
                                                    <option value="completed" <?php echo strtolower((string) $t['statut']) === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                </select>
                                                <input type="hidden" name="update_task" value="1">
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" action="dashboard_chef.php?page=taches" class="task-inline-form">
                                                <input type="hidden" name="task_id" value="<?php echo intval($t['Id']) ?>">
                                                <select name="assigned_to_user_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                                    <option value="">-- Aucun membre --</option>
                                                    <?php if ($members_result && mysqli_num_rows($members_result) > 0): while ($member = mysqli_fetch_assoc($members_result)): ?>
                                                            <option value="<?php echo intval($member['Id']) ?>" <?php echo intval($t['assigned_to_user_id']) === intval($member['Id']) ? 'selected' : '' ?>><?php echo h($member['fist_name'] . ' ' . $member['last_name']) ?></option>
                                                    <?php endwhile;
                                                    endif; ?>
                                                </select>
                                                <input type="hidden" name="status" value="<?php echo h($t['statut']) ?>">
                                                <input type="hidden" name="update_task" value="1">
                                            </form>
                                        </td>
                                        <td class="task-actions">
                                            <a class="btn-action btn-edit" href="?page=taches&edit_task=<?php echo intval($t['Id']) ?>">✏️ Edit</a>
                                            <a class="btn-action btn-delete" href="?page=taches&delete_task=<?php echo intval($t['Id']) ?>" onclick="return confirm('Supprimer cette tâche ?')">🗑️ Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">No tasks found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($edit_task): ?>
                <div id="editTaskModal" class="modal-panel active">
                    <div class="modal-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>✏️ Edit task</h4>
                            <a class="btn btn-sm btn-outline-secondary" href="dashboard_chef.php?page=taches">❌</a>
                        </div>
                        <form method="POST" action="dashboard_chef.php?page=taches">
                            <input type="hidden" name="task_id" value="<?php echo intval($edit_task['Id']) ?>">
                            <div class="mb-3">
                                <label class="form-label">Task name</label>
                                <input type="text" name="title" class="form-control" value="<?php echo h($edit_task['title']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo h($edit_task['description']) ?></textarea>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" name="start_date" class="form-control" value="<?php echo h($edit_task['creation_date']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="planned" <?php echo strtolower((string) $edit_task['statut']) === 'planned' ? 'selected' : '' ?>>Planifié</option>
                                        <option value="in_progress" <?php echo strtolower((string) $edit_task['statut']) === 'in_progress' ? 'selected' : '' ?>>En cours</option>
                                        <option value="pending" <?php echo strtolower((string) $edit_task['statut']) === 'pending' ? 'selected' : '' ?>>En attente</option>
                                        <option value="completed" <?php echo strtolower((string) $edit_task['statut']) === 'completed' ? 'selected' : '' ?>>Terminé</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label">Duration value</label>
                                    <input type="number" name="duration_value" class="form-control" min="1" value="<?php echo intval($edit_task['duration_value'] ?: 1) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Duration unit</label>
                                    <select name="duration_unit" class="form-select">
                                        <option value="hour" <?php echo strtolower((string) $edit_task['duration_unit']) === 'hour' ? 'selected' : '' ?>>Hour</option>
                                        <option value="day" <?php echo strtolower((string) $edit_task['duration_unit']) === 'day' ? 'selected' : '' ?>>Day</option>
                                        <option value="week" <?php echo strtolower((string) $edit_task['duration_unit']) === 'week' ? 'selected' : '' ?>>Week</option>
                                        <option value="month" <?php echo strtolower((string) $edit_task['duration_unit']) === 'month' ? 'selected' : '' ?>>Month</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Assign to member</label>
                                <select name="assigned_to_user_id" class="form-select">
                                    <option value="">-- Aucun membre --</option>
                                    <?php
                                    $edit_members = mysqli_query($connexion, "SELECT u.Id, u.fist_name, u.last_name FROM $member_table pm JOIN users u ON pm.Id_users = u.Id WHERE pm.Id_project = " . intval($edit_task['project_id']) . " ORDER BY u.fist_name, u.last_name");
                                    if ($edit_members): while ($member = mysqli_fetch_assoc($edit_members)): ?>
                                            <option value="<?php echo intval($member['Id']) ?>" <?php echo intval($edit_task['assigned_to_user_id']) === intval($member['Id']) ? 'selected' : '' ?>><?php echo h($member['fist_name'] . ' ' . $member['last_name']) ?></option>
                                    <?php endwhile;
                                    endif; ?>
                                </select>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <a class="btn btn-secondary" href="dashboard_chef.php?page=taches">Cancel</a>
                                <button type="submit" name="save_task" class="btn btn-primary">Save changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($page === 'nouvelle_tache'): ?>
            <?php $mes_projets = mysqli_query($connexion, "SELECT Id, name FROM project WHERE id_users = $user_id ORDER BY name");
            $project_members_map = [];
            if ($mes_projets && mysqli_num_rows($mes_projets) > 0) {
                $all_projects = mysqli_query($connexion, "SELECT Id, name FROM project WHERE id_users = $user_id ORDER BY name");
                while ($proj = mysqli_fetch_assoc($all_projects)) {
                    $members_query = mysqli_query($connexion, "SELECT u.Id, u.fist_name, u.last_name FROM $member_table pm JOIN users u ON pm.Id_users = u.Id WHERE pm.Id_project = " . intval($proj['Id']) . " ORDER BY u.fist_name, u.last_name");
                    $members = [];
                    if ($members_query) {
                        while ($member = mysqli_fetch_assoc($members_query)) {
                            $members[] = ['id' => intval($member['Id']), 'name' => h($member['fist_name'] . ' ' . $member['last_name'])];
                        }
                    }
                    $project_members_map[intval($proj['Id'])] = $members;
                }
            }
            ?>
            <div class="card-box">
                <h2>➕ New task</h2>
                <form method="POST" action="dashboard_chef.php?page=nouvelle_tache">
                    <div class="mb-3"><label class="form-label">Task name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                    <div class="mb-3"><label class="form-label">Projet lié</label>
                        <select name="id_project" id="taskProjectSelect" class="form-select" required>
                            <option value="">-- Choose project --</option>
                            <?php if ($mes_projets && mysqli_num_rows($mes_projets) > 0): while ($proj = mysqli_fetch_assoc($mes_projets)): ?>
                                    <option value="<?php echo intval($proj['Id']) ?>"><?php echo h($proj['name']) ?></option>
                            <?php endwhile;
                            endif; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Initial status</label>
                            <input type="text" class="form-control" value="Planifié" disabled>
                            <input type="hidden" name="status" value="planned">
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <label class="form-label">Duration value</label>
                            <input type="number" name="duration_value" class="form-control" min="1" value="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Duration unit</label>
                            <select name="duration_unit" class="form-select">
                                <option value="hour">Hour</option>
                                <option value="day" selected>Day</option>
                                <option value="week">Week</option>
                                <option value="month">Month</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Assign to member</label>
                            <select name="assigned_to_user_id" id="assignedToSelect" class="form-select">
                                <option value="">-- Aucun membre --</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="add_task" class="btn btn-primary mt-3">Save</button>
                </form>
            </div>
            <script>
                const membersByProject = <?php echo json_encode($project_members_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                const taskProjectSelect = document.getElementById('taskProjectSelect');
                const assignedToSelect = document.getElementById('assignedToSelect');

                function populateAssignedMembers() {
                    const projectId = taskProjectSelect.value;
                    assignedToSelect.innerHTML = '<option value="">-- Aucun membre --</option>';
                    const members = membersByProject[projectId] || [];
                    members.forEach(member => {
                        const option = document.createElement('option');
                        option.value = member.id;
                        option.textContent = member.name;
                        assignedToSelect.appendChild(option);
                    });
                }
                if (taskProjectSelect) {
                    taskProjectSelect.addEventListener('change', populateAssignedMembers);
                    populateAssignedMembers();
                }
            </script>

        <?php else: ?>
            <div class="card-box">
                <h2>Page not found</h2>
                <p>Please choose a section from the menu.</p>
            </div>
        <?php endif; ?>
    </div>


    <script>
        // open new-project modal when add_project POST had validation error and modal should re-open:
        document.querySelectorAll('.btn-success').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('projectModal').classList.add('active');
            });
        });
    </script>



    <!-- MODAL MEMBERS -->
    <div id="membersModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:#fff; padding:20px; border-radius:10px; width:500px; max-height:80vh; overflow-y:auto;">
            <div class="d-flex justify-content-between mb-3">
                <h5>Project Members</h5>
                <button type="button" class="btn-close" onclick="closeMembersModal()"></button>
            </div>

            <h6>Current Members</h6>
            <div id="membersList" class="mb-3"></div>
            <hr>

            <h6>Add Member</h6>
            <form method="post" action="dashboard_chef.php?page=projets">
                <input type="hidden" name="project_id" id="projectIdInput">
                <select id="addMemberSelect" name="user_id" class="form-select" required>
                    <option value="">Choose Member</option>
                    <?php
                    $members = mysqli_query($connexion, "SELECT Id, fist_name, last_name, email FROM users WHERE LOWER(role) = 'member'");
                    while ($m = mysqli_fetch_assoc($members)) {
                        echo "<option value='" . $m['Id'] . "'>" . $m['fist_name'] . " " . $m['last_name'] . " - " . $m['email'] . "</option>";
                    }
                    ?>
                </select>
                <button type="submit" name="assign_member" class="btn btn-primary mt-3 w-100">Assign</button>
            </form>
        </div>
    </div>

    <script>
        function viewMembers(projectId) {
            document.getElementById('projectIdInput').value = projectId;
            document.getElementById('membersModal').style.display = 'flex';

            fetch('get_members.php?project_id=' + projectId)
                .then(res => res.text())
                .then(data => {
                    document.getElementById('membersList').innerHTML = data;
                });
        }

        function closeMembersModal() {
            document.getElementById('membersModal').style.display = 'none';
            location.reload();
        }
    </script>

</body>

<script>
    let urlToDelete = "";

    function showTopAlert(url) {
        urlToDelete = url;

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
<?php mysqli_close($connexion); ?>