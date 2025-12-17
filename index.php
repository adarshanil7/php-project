<?php
require_once 'config.php';

// Fetch all forms
$forms = fetchAll("SELECT * FROM forms ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dynamic Form Builder - Available Forms</title>
    <?php include 'styles.php'; ?>
</head>
<body>
    <div class="container">
        <h1>📋 Dynamic Form Builder</h1>
        <p style="color: #666; margin-bottom: 30px;">
            Welcome! Select a form below to fill out and submit.
        </p>
        
        <div class="nav-links">
            <a href="admin/index.php" class="btn btn-secondary">🔧 Admin Panel</a>
        </div>

        <?php if (empty($forms)): ?>
            <div class="empty-state">
                <div style="font-size: 64px; opacity: 0.3;">📝</div>
                <h3>No Forms Available</h3>
                <p>There are currently no forms available to fill out.</p>
                <a href="admin/create_form.php" class="btn btn-primary">Create Your First Form</a>
            </div>
        <?php else: ?>
            <h2>Available Forms (<?php echo count($forms); ?>)</h2>
            
            <div class="grid">
                <?php foreach ($forms as $form): ?>
                    <?php
                    // Get field count
                    $field_count = fetchSingle("SELECT COUNT(*) as count FROM form_fields WHERE form_id = {$form['id']}")['count'];
                    
                    // Get response count
                    $response_count = fetchSingle("SELECT COUNT(*) as count FROM form_responses WHERE form_id = {$form['id']}")['count'];
                    ?>
                    
                    <div class="card">
                        <h3><?php echo htmlspecialchars($form['form_name']); ?></h3>
                        
                        <?php if ($form['description']): ?>
                            <p><?php echo htmlspecialchars($form['description']); ?></p>
                        <?php endif; ?>
                        
                        <div style="margin: 15px 0;">
                            <span class="badge badge-info"><?php echo $field_count; ?> fields</span>
                            <span class="badge badge-success"><?php echo $response_count; ?> responses</span>
                        </div>
                        
                        <p style="color: #999; font-size: 12px; margin-bottom: 15px;">
                            Created: <?php echo date('M d, Y', strtotime($form['created_at'])); ?>
                        </p>
                        
                        <a href="form.php?form_id=<?php echo $form['id']; ?>" class="btn btn-primary" style="width: 100%;">
                            📝 Fill This Form
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Info Section -->
        <div style="margin-top: 40px; padding: 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; color: white;">
            <h3 style="color: white;">ℹ️ About This System</h3>
            <p style="margin-top: 15px; line-height: 1.6;">
                This is a <strong>Dynamic Form Builder</strong> system where administrators can create any number of forms 
                with custom fields. All forms and fields are stored in the database and rendered dynamically. 
                No forms or fields are hardcoded!
            </p>
            <ul style="margin-top: 15px; line-height: 1.8; padding-left: 20px;">
                <li>✅ Admins create forms dynamically</li>
                <li>✅ Multiple field types supported (text, dropdown, checkbox, etc.)</li>
                <li>✅ User submissions stored in normalized database structure</li>
                <li>✅ Admins can view all responses field-by-field</li>
            </ul>
        </div>
    </div>
</body>
</html>
