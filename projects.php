<?php
require_once 'config.php';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/csrf_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }

    $action = $_POST['action'] ?? '';

    // CREATE
    if ($action == 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($name)) {
            $error = "Project name is required.";
        } else {
            $stmt = $conn->prepare("INSERT INTO projects (user_id, name, description, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $user_id, $name, $description, $status);

            if ($stmt->execute()) {
                $success = "Project created successfully.";
            } else {
                $error = "Error creating project. Please try again.";
            }
            $stmt->close();
        }
    }

    // UPDATE
    if ($action == 'update') {
        $project_id = intval($_POST['project_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($name)) {
            $error = "Project name is required.";
        } elseif ($project_id > 0) {
            $stmt = $conn->prepare("UPDATE projects SET name = ?, description = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sssii", $name, $description, $status, $project_id, $user_id);

            if ($stmt->execute()) {
                $success = "Project updated successfully.";
            } else {
                $error = "Error updating project. Please try again.";
            }
            $stmt->close();
        }
    }

    // DELETE
    if ($action == 'delete') {
        $project_id = intval($_POST['project_id'] ?? 0);

        if ($project_id > 0) {
            $stmt = $conn->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $project_id, $user_id);

            if ($stmt->execute()) {
                $success = "Project deleted successfully.";
            } else {
                $error = "Error deleting project. Please try again.";
            }
            $stmt->close();
        }
    }
}

// Fetch all projects for the current user
$stmt = $conn->prepare("SELECT id, name, description, status, created_at, updated_at FROM projects WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$projects = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// If editing, fetch the project data
$editing_project = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT id, name, description, status FROM projects WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editing_project = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - <?php echo APP_NAME; ?></title>
    <?php include __DIR__ . '/includes/theme_head.php'; ?>
    <style>
        .projects-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .project-form {
            background: #f9f9f9;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        .projects-list {
            display: grid;
            gap: 20px;
        }
        .project-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .project-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        .project-title {
            font-size: 1.3em;
            margin: 0;
        }
        .project-status {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 0.9em;
        }
        .status-active { background: #4CAF50; color: white; }
        .status-completed { background: #2196F3; color: white; }
        .status-on_hold { background: #FF9800; color: white; }
        .project-actions {
            margin-top: 15px;
        }
        .btn {
            display: inline-block;
            padding: 8px 15px;
            margin-right: 10px;
            text-decoration: none;
            border-radius: 3px;
            border: none;
            cursor: pointer;
        }
        .btn-edit { background: #2196F3; color: white; }
        .btn-delete { background: #f44336; color: white; }
        .btn-cancel { background: #9E9E9E; color: white; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/skip_link.php'; ?>
    <main class="projects-container" id="main-content" tabindex="-1">
        <h1>Projects</h1>

        <?php
        if ($error) echo "<p class='error' role='alert' aria-live='assertive'>" . htmlspecialchars($error) . "</p>";
        if ($success) echo "<p class='success' role='status' aria-live='polite'>" . htmlspecialchars($success) . "</p>";
        ?>

        <!-- Create/Edit Form -->
        <div class="project-form">
            <h2><?php echo $editing_project ? 'Edit Project' : 'Create New Project'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="<?php echo $editing_project ? 'update' : 'create'; ?>">
                <?php if ($editing_project): ?>
                    <input type="hidden" name="project_id" value="<?php echo $editing_project['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Project Name:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($editing_project['name'] ?? ''); ?>" required aria-required="true">
                </div>

                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($editing_project['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="active" <?php echo ($editing_project['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo ($editing_project['status'] ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="on_hold" <?php echo ($editing_project['status'] ?? '') == 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                    </select>
                </div>

                <button type="submit" class="btn"><?php echo $editing_project ? 'Update Project' : 'Create Project'; ?></button>
                <?php if ($editing_project): ?>
                    <a href="projects.php" class="btn btn-cancel">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Projects List -->
        <h2>Your Projects</h2>
        <div class="projects-list">
            <?php if (empty($projects)): ?>
                <p>No projects found. Create your first project above!</p>
            <?php else: ?>
                <?php foreach ($projects as $project): ?>
                    <div class="project-card">
                        <div class="project-header">
                            <h3 class="project-title"><?php echo htmlspecialchars($project['name']); ?></h3>
                            <span class="project-status status-<?php echo $project['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                            </span>
                        </div>
                        <p><?php echo htmlspecialchars($project['description'] ?? 'No description'); ?></p>
                        <p><small>Created: <?php echo date('M d, Y', strtotime($project['created_at'])); ?> |
                            Updated: <?php echo date('M d, Y', strtotime($project['updated_at'])); ?></small></p>

                        <div class="project-actions">
                            <a href="tasks.php?project=<?php echo $project['id']; ?>" class="btn" style="background: #4CAF50; color: white;">View Tasks</a>
                            <a href="projects.php?edit=<?php echo $project['id']; ?>" class="btn btn-edit">Edit</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this project?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <p style="margin-top: 30px;"><a href="dashboard.php">Back to Dashboard</a></p>
    </div>
</body>
</html>
