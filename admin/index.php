<?php
require_once '../config.php';

// Fetch all forms
$forms = fetchAll("SELECT * FROM forms ORDER BY created_at DESC");

// Handle form deletion
if (isset($_GET['delete'])) {
    $form_id = (int)$_GET['delete'];
    executeQuery("DELETE FROM forms WHERE id = $form_id");
    header("Location: index.php?deleted=1");
    exit;
}

$message = '';
if (isset($_GET['deleted'])) {
    $message = showSuccess('Form deleted successfully!');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Manage Forms</title>
    <?php include '../styles.php'; ?>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Panel - Manage Forms</h1>
        
        <div class="nav-links">
            <a href="create_form.php" class="btn btn-success">➕ Create New Form</a>
            <a href="../index.php" class="btn btn-secondary">👁️ User View</a>
        </div>

        <?php echo $message; ?>

        <?php if (empty($forms)): ?>
            <div class="empty-state">
                <div style="font-size: 64px; opacity: 0.3;">📋</div>
                <h3>No Forms Created Yet</h3>
                <p>Click "Create New Form" to get started!</p>
            </div>
        <?php else: ?>
            <h2>All Forms (<?php echo count($forms); ?>)</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Form Name</th>
                        <th>Description</th>
                        <th>Fields</th>
                        <th>Responses</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($forms as $form): ?>
                        <?php
                        // Get field count
                        $field_count = fetchSingle("SELECT COUNT(*) as count FROM form_fields WHERE form_id = {$form['id']}")['count'];
                        
                        // Get response count
                        $response_count = fetchSingle("SELECT COUNT(*) as count FROM form_responses WHERE form_id = {$form['id']}")['count'];
                        ?>
                        <tr>
                            <td><?php echo $form['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($form['form_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($form['description']); ?></td>
                            <td><span class="badge badge-info"><?php echo $field_count; ?> fields</span></td>
                            <td><span class="badge badge-success"><?php echo $response_count; ?> responses</span></td>
                            <td><?php echo date('M d, Y', strtotime($form['created_at'])); ?></td>
                            <td>
                                <a href="view_responses.php?form_id=<?php echo $form['id']; ?>" class="btn btn-small">
                                    📊 View Responses
                                </a>
                                <a href="?delete=<?php echo $form['id']; ?>" 
                                   class="btn btn-small btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this form? All responses will be deleted too.')">
                                    🗑️ Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div style="margin-top: 40px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <h3>📊 System Statistics</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                <?php
                $total_forms = count($forms);
                $total_fields = fetchSingle("SELECT COUNT(*) as count FROM form_fields")['count'];
                $total_responses = fetchSingle("SELECT COUNT(*) as count FROM form_responses")['count'];
                $total_values = fetchSingle("SELECT COUNT(*) as count FROM form_response_values")['count'];
                ?>
                <div class="card">
                    <h4 style="color: #667eea;">Total Forms</h4>
                    <h2 style="color: #333;"><?php echo $total_forms; ?></h2>
                </div>
                <div class="card">
                    <h4 style="color: #28a745;">Total Fields</h4>
                    <h2 style="color: #333;"><?php echo $total_fields; ?></h2>
                </div>
                <div class="card">
                    <h4 style="color: #17a2b8;">Total Responses</h4>
                    <h2 style="color: #333;"><?php echo $total_responses; ?></h2>
                </div>
                <div class="card">
                    <h4 style="color: #ffc107;">Total Values Stored</h4>
                    <h2 style="color: #333;"><?php echo $total_values; ?></h2>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
