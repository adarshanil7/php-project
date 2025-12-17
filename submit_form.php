<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$form_id = (int)$_POST['form_id'];
$user_id = $_SESSION['user_id']; // From session (set in config.php)

// Verify form exists
$form = fetchSingle("SELECT * FROM forms WHERE id = $form_id");

if (!$form) {
    die("Invalid form!");
}

// Fetch all fields for validation
$fields = fetchAll("SELECT * FROM form_fields WHERE form_id = $form_id");

// Validate required fields
$errors = [];
foreach ($fields as $field) {
    $field_name = "field_" . $field['id'];
    
    if ($field['required']) {
        if ($field['type'] === 'checkbox') {
            // Checkbox fields come as array
            if (empty($_POST[$field_name])) {
                $errors[] = "'{$field['label']}' is required.";
            }
        } else {
            if (empty($_POST[$field_name])) {
                $errors[] = "'{$field['label']}' is required.";
            }
        }
    }
}

if (!empty($errors)) {
    // Show errors
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Validation Error</title>
        <?php include 'styles.php'; ?>
    </head>
    <body>
        <div class="container">
            <h1>❌ Validation Error</h1>
            
            <div class="alert alert-error">
                <strong>Please fix the following errors:</strong>
                <ul style="margin-top: 10px; padding-left: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <a href="form.php?form_id=<?php echo $form_id; ?>" class="btn btn-primary">← Go Back to Form</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Start transaction
$conn = getDBConnection();
$conn->begin_transaction();

try {
    // Insert main response record
    $sql = "INSERT INTO form_responses (form_id, user_id, submitted_at) 
            VALUES ($form_id, $user_id, NOW())";
    
    if (!executeQuery($sql)) {
        throw new Exception("Failed to create response record");
    }
    
    $response_id = getLastInsertId();
    
    // Insert all field values
    foreach ($fields as $field) {
        $field_name = "field_" . $field['id'];
        $field_id = $field['id'];
        
        // Get value based on field type
        if ($field['type'] === 'checkbox') {
            // Checkboxes come as array - join with commas
            $value = isset($_POST[$field_name]) && is_array($_POST[$field_name]) 
                     ? implode(', ', $_POST[$field_name]) 
                     : '';
        } else {
            $value = $_POST[$field_name] ?? '';
        }
        
        $value = sanitize($value);
        
        // Insert value
        $sql = "INSERT INTO form_response_values (response_id, field_id, value) 
                VALUES ($response_id, $field_id, '$value')";
        
        if (!executeQuery($sql)) {
            throw new Exception("Failed to save field value");
        }
    }
    
    // Commit transaction
    $conn->commit();
    
    // Success! Redirect to success page
    header("Location: submit_form.php?success=1&form_id=$form_id");
    exit;
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Submission Error</title>
        <?php include 'styles.php'; ?>
    </head>
    <body>
        <div class="container">
            <h1>❌ Submission Error</h1>
            
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($e->getMessage()); ?>
            </div>

            <a href="form.php?form_id=<?php echo $form_id; ?>" class="btn btn-primary">← Go Back to Form</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Success page
if (isset($_GET['success']) && isset($_GET['form_id'])) {
    $form_id = (int)$_GET['form_id'];
    $form = fetchSingle("SELECT * FROM forms WHERE id = $form_id");
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Form Submitted Successfully</title>
        <?php include 'styles.php'; ?>
    </head>
    <body>
        <div class="container">
            <div style="text-align: center; padding: 60px 20px;">
                <div style="font-size: 80px; margin-bottom: 20px;">✅</div>
                <h1>Form Submitted Successfully!</h1>
                
                <div class="alert alert-success" style="margin: 30px auto; max-width: 600px;">
                    Thank you for submitting the <strong><?php echo htmlspecialchars($form['form_name']); ?></strong>!<br>
                    Your response has been recorded.
                </div>

                <div style="margin-top: 40px;">
                    <a href="index.php" class="btn btn-primary" style="padding: 15px 30px; font-size: 16px;">
                        📋 View All Forms
                    </a>
                    <a href="form.php?form_id=<?php echo $form_id; ?>" class="btn btn-secondary" style="padding: 15px 30px; font-size: 16px; margin-left: 10px;">
                        📝 Submit Another Response
                    </a>
                </div>

                <div style="margin-top: 60px; padding: 25px; background: #f8f9fa; border-radius: 8px; max-width: 600px; margin-left: auto; margin-right: auto;">
                    <h3 style="color: #667eea; margin-bottom: 15px;">📊 What Happens Next?</h3>
                    <p style="color: #666; line-height: 1.6;">
                        Your submission has been stored in our database and is now visible to administrators.
                        They can view your response along with all field values you provided.
                    </p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
