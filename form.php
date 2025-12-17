<?php
require_once 'config.php';

if (!isset($_GET['form_id'])) {
    header("Location: index.php");
    exit;
}

$form_id = (int)$_GET['form_id'];

// Fetch form details
$form = fetchSingle("SELECT * FROM forms WHERE id = $form_id");

if (!$form) {
    header("Location: index.php");
    exit;
}

// Fetch all fields for this form
$fields = fetchAll("
    SELECT * FROM form_fields 
    WHERE form_id = $form_id 
    ORDER BY sort_order
");

if (empty($fields)) {
    $error = "This form has no fields configured.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($form['form_name']); ?></title>
    <?php include 'styles.php'; ?>
</head>
<body>
    <div class="container">
        <h1><?php echo htmlspecialchars($form['form_name']); ?></h1>
        
        <?php if ($form['description']): ?>
            <div class="alert alert-info">
                <?php echo htmlspecialchars($form['description']); ?>
            </div>
        <?php endif; ?>
        
        <div class="nav-links">
            <a href="index.php" class="btn btn-secondary">← Back to Forms</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php else: ?>
            <form method="POST" action="submit_form.php" style="background: #f8f9fa; padding: 30px; border-radius: 10px;">
                <input type="hidden" name="form_id" value="<?php echo $form_id; ?>">
                
                <?php foreach ($fields as $field): ?>
                    <div class="form-group">
                        <label>
                            <?php echo htmlspecialchars($field['label']); ?>
                            <?php if ($field['required']): ?>
                                <span class="required-badge">Required</span>
                            <?php endif; ?>
                        </label>
                        
                        <?php
                        // Dynamic field rendering based on type
                        $field_name = "field_" . $field['id'];
                        $required = $field['required'] ? 'required' : '';
                        $placeholder = htmlspecialchars($field['placeholder']);
                        
                        switch ($field['type']) {
                            case 'text':
                                echo "<input type='text' name='$field_name' placeholder='$placeholder' $required>";
                                break;
                                
                            case 'email':
                                echo "<input type='email' name='$field_name' placeholder='$placeholder' $required>";
                                break;
                                
                            case 'number':
                                echo "<input type='number' name='$field_name' placeholder='$placeholder' $required>";
                                break;
                                
                            case 'date':
                                echo "<input type='date' name='$field_name' $required>";
                                break;
                                
                            case 'textarea':
                                echo "<textarea name='$field_name' placeholder='$placeholder' $required></textarea>";
                                break;
                                
                            case 'dropdown':
                                // Fetch options
                                $options = fetchAll("SELECT * FROM field_options WHERE field_id = {$field['id']} ORDER BY sort_order");
                                echo "<select name='$field_name' $required>";
                                echo "<option value=''>-- Select --</option>";
                                foreach ($options as $option) {
                                    echo "<option value='" . htmlspecialchars($option['option_text']) . "'>" 
                                         . htmlspecialchars($option['option_text']) . "</option>";
                                }
                                echo "</select>";
                                break;
                                
                            case 'radio':
                                // Fetch options
                                $options = fetchAll("SELECT * FROM field_options WHERE field_id = {$field['id']} ORDER BY sort_order");
                                echo "<div class='radio-group'>";
                                foreach ($options as $option) {
                                    $option_value = htmlspecialchars($option['option_text']);
                                    echo "<div class='radio-item'>";
                                    echo "<input type='radio' id='radio_{$field['id']}_{$option['id']}' name='$field_name' value='$option_value' $required>";
                                    echo "<label for='radio_{$field['id']}_{$option['id']}'>$option_value</label>";
                                    echo "</div>";
                                }
                                echo "</div>";
                                break;
                                
                            case 'checkbox':
                                // Fetch options
                                $options = fetchAll("SELECT * FROM field_options WHERE field_id = {$field['id']} ORDER BY sort_order");
                                echo "<div class='checkbox-group'>";
                                foreach ($options as $option) {
                                    $option_value = htmlspecialchars($option['option_text']);
                                    echo "<div class='checkbox-item'>";
                                    echo "<input type='checkbox' id='checkbox_{$field['id']}_{$option['id']}' name='{$field_name}[]' value='$option_value'>";
                                    echo "<label for='checkbox_{$field['id']}_{$option['id']}'>$option_value</label>";
                                    echo "</div>";
                                }
                                echo "</div>";
                                break;
                        }
                        ?>
                    </div>
                <?php endforeach; ?>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn btn-success" style="padding: 15px 40px; font-size: 16px;">
                        ✅ Submit Form
                    </button>
                    <a href="index.php" class="btn btn-secondary" style="padding: 15px 40px; font-size: 16px; margin-left: 10px;">
                        Cancel
                    </a>
                </div>
            </form>

            <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffc107;">
                <h4 style="color: #856404; margin-bottom: 10px;">💡 Form Information</h4>
                <p style="color: #856404; margin: 0;">
                    This form has <strong><?php echo count($fields); ?> fields</strong>. 
                    Fields marked as "Required" must be filled before submission.
                    <?php
                    $required_count = 0;
                    foreach ($fields as $field) {
                        if ($field['required']) $required_count++;
                    }
                    if ($required_count > 0) {
                        echo "<br><strong>$required_count required field(s)</strong> must be completed.";
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
