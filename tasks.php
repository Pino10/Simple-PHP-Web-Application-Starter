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
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $project_id = !empty($_POST['project_id']) ? intval($_POST['project_id']) : null;
        $status = $_POST['status'] ?? 'pending';
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        if (empty($title)) {
            $error = "Task title is required.";
        } else {
            // Verify project belongs to user if project_id is set
            if ($project_id !== null) {
                $verify_stmt = $conn->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
                $verify_stmt->bind_param("ii", $project_id, $user_id);
                $verify_stmt->execute();
                $verify_result = $verify_stmt->get_result();
                if ($verify_result->num_rows == 0) {
                    $error = "Invalid project selected.";
                    $project_id = null;
                }
                $verify_stmt->close();
            }

            if (empty($error)) {
                $stmt = $conn->prepare("INSERT INTO tasks (user_id, project_id, title, description, status, due_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iissss", $user_id, $project_id, $title, $description, $status, $due_date);

                if ($stmt->execute()) {
                    $success = "Task created successfully.";
                } else {
                    $error = "Error creating task. Please try again.";
                }
                $stmt->close();
            }
        }
    }

    // UPDATE
    if ($action == 'update') {
        $task_id = intval($_POST['task_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $project_id = !empty($_POST['project_id']) ? intval($_POST['project_id']) : null;
        $status = $_POST['status'] ?? 'pending';
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        if (empty($title)) {
            $error = "Task title is required.";
        } elseif ($task_id > 0) {
            // Verify project belongs to user if project_id is set
            if ($project_id !== null) {
                $verify_stmt = $conn->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
                $verify_stmt->bind_param("ii", $project_id, $user_id);
                $verify_stmt->execute();
                $verify_result = $verify_stmt->get_result();
                if ($verify_result->num_rows == 0) {
                    $error = "Invalid project selected.";
                    $project_id = null;
                }
                $verify_stmt->close();
            }

            if (empty($error)) {
                $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, project_id = ?, status = ?, due_date = ? WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ssissii", $title, $description, $project_id, $status, $due_date, $task_id, $user_id);

                if ($stmt->execute()) {
                    $success = "Task updated successfully.";
                } else {
                    $error = "Error updating task. Please try again.";
                }
                $stmt->close();
            }
        }
    }

    // DELETE
    if ($action == 'delete') {
        $task_id = intval($_POST['task_id'] ?? 0);

        if ($task_id > 0) {
            $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $task_id, $user_id);

            if ($stmt->execute()) {
                $success = "Task deleted successfully.";
            } else {
                $error = "Error deleting task. Please try again.";
            }
            $stmt->close();
        }
    }
}

// Get filter parameters
$filter_project = isset($_GET['project']) ? intval($_GET['project']) : null;
$filter_status = isset($_GET['status']) ? $_GET['status'] : null;

// Build query with filters
$query = "SELECT t.id, t.title, t.description, t.status, t.due_date, t.created_at, t.updated_at, t.project_id, p.name as project_name
          FROM tasks t
          LEFT JOIN projects p ON t.project_id = p.id
          WHERE t.user_id = ?";
$params = [$user_id];
$types = "i";

if ($filter_project) {
    $query .= " AND t.project_id = ?";
    $params[] = $filter_project;
    $types .= "i";
}

if ($filter_status) {
    $query .= " AND t.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$tasks = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's projects for dropdown
$projects_stmt = $conn->prepare("SELECT id, name FROM projects WHERE user_id = ? ORDER BY name");
$projects_stmt->bind_param("i", $user_id);
$projects_stmt->execute();
$projects_result = $projects_stmt->get_result();
$projects = $projects_result->fetch_all(MYSQLI_ASSOC);
$projects_stmt->close();

// If editing, fetch the task data
$editing_task = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT id, title, description, project_id, status, due_date FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editing_task = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tasks - <?php echo APP_NAME; ?></title>
    <?php include __DIR__ . '/includes/theme_head.php'; ?>
    <style>
        .tasks-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .task-form {
            background: #f9f9f9;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 5px;
        }
        .filters {
            background: #e9e9e9;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filters label {
            margin-right: 5px;
        }
        .filters select {
            padding: 5px 10px;
        }
        .tasks-list {
            display: grid;
            gap: 15px;
        }
        .task-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #ccc;
        }
        .task-card.status-pending { border-left-color: #FF9800; }
        .task-card.status-in_progress { border-left-color: #2196F3; }
        .task-card.status-completed { border-left-color: #4CAF50; }
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        .task-title {
            font-size: 1.2em;
            margin: 0;
        }
        .task-status {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 0.85em;
            white-space: nowrap;
        }
        .status-pending { background: #FF9800; color: white; }
        .status-in_progress { background: #2196F3; color: white; }
        .status-completed { background: #4CAF50; color: white; }
        .task-meta {
            font-size: 0.9em;
            color: #666;
            margin: 10px 0;
        }
        .task-project {
            display: inline-block;
            background: #e3f2fd;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.85em;
            margin-right: 10px;
        }
        .task-due-date {
            color: #f44336;
            font-weight: bold;
        }
        .task-actions {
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
            font-size: 0.9em;
        }
        .btn-edit { background: #2196F3; color: white; }
        .btn-delete { background: #f44336; color: white; }
        .btn-cancel { background: #9E9E9E; color: white; }
        .btn-filter { background: #4CAF50; color: white; }
        .btn-clear { background: #757575; color: white; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/skip_link.php'; ?>
    <main class="tasks-container" id="main-content" tabindex="-1">
        <h1>Tasks</h1>

        <?php
        if ($error) echo "<p class='error' role='alert' aria-live='assertive'>" . htmlspecialchars($error) . "</p>";
        if ($success) echo "<p class='success' role='status' aria-live='polite'>" . htmlspecialchars($success) . "</p>";
        ?>

        <!-- Create/Edit Form -->
        <div class="task-form">
            <h2><?php echo $editing_task ? 'Edit Task' : 'Create New Task'; ?></h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="action" value="<?php echo $editing_task ? 'update' : 'create'; ?>">
                <?php if ($editing_task): ?>
                    <input type="hidden" name="task_id" value="<?php echo $editing_task['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="title">Task Title:</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($editing_task['title'] ?? ''); ?>" required aria-required="true">
                </div>

                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($editing_task['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="project_id">Project:</label>
                    <select id="project_id" name="project_id">
                        <option value="">No Project</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>"
                                <?php
                                $selected_project = $editing_task['project_id'] ?? $filter_project ?? '';
                                echo $selected_project == $project['id'] ? 'selected' : '';
                                ?>>
                                <?php echo htmlspecialchars($project['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="pending" <?php echo ($editing_task['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo ($editing_task['status'] ?? '') == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="completed" <?php echo ($editing_task['status'] ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="due_date">Due Date:</label>
                    <input type="date" id="due_date" name="due_date" value="<?php echo htmlspecialchars($editing_task['due_date'] ?? ''); ?>">
                </div>

                <button type="submit" class="btn"><?php echo $editing_task ? 'Update Task' : 'Create Task'; ?></button>
                <?php if ($editing_task): ?>
                    <a href="tasks.php" class="btn btn-cancel">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div>
                    <label for="filter_project">Project:</label>
                    <select id="filter_project" name="project">
                        <option value="">All Projects</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>"
                                <?php echo $filter_project == $project['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($project['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="filter_status">Status:</label>
                    <select id="filter_status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo $filter_status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-filter">Apply Filters</button>
                <a href="tasks.php" class="btn btn-clear">Clear Filters</a>
            </form>
        </div>

        <!-- Tasks List -->
        <h2>Your Tasks (<?php echo count($tasks); ?>)</h2>
        <div class="tasks-list">
            <?php if (empty($tasks)): ?>
                <p>No tasks found. Create your first task above!</p>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-card status-<?php echo $task['status']; ?>">
                        <div class="task-header">
                            <h3 class="task-title"><?php echo htmlspecialchars($task['title']); ?></h3>
                            <span class="task-status status-<?php echo $task['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                            </span>
                        </div>

                        <p><?php echo htmlspecialchars($task['description'] ?? 'No description'); ?></p>

                        <div class="task-meta">
                            <?php if ($task['project_name']): ?>
                                <span class="task-project">📁 <?php echo htmlspecialchars($task['project_name']); ?></span>
                            <?php endif; ?>
                            <?php if ($task['due_date']): ?>
                                <span class="task-due-date">📅 Due: <?php echo date('M d, Y', strtotime($task['due_date'])); ?></span>
                            <?php endif; ?>
                        </div>

                        <p><small>Created: <?php echo date('M d, Y', strtotime($task['created_at'])); ?> |
                            Updated: <?php echo date('M d, Y', strtotime($task['updated_at'])); ?></small></p>

                        <div class="task-actions">
                            <a href="tasks.php?edit=<?php echo $task['id']; ?>" class="btn btn-edit">Edit</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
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
