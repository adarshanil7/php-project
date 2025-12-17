<?php
require_once '../config.php';

$message = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_name = sanitize($_POST['form_name']);
    $description = sanitize($_POST['description']);
    $fields = $_POST['fields'] ?? [];
    
    if (empty($form_name)) {
        $message = showError('Form name is required!');
    } elseif (empty($fields)) {
        $message = showError('Please add at least one field!');
    } else {
        // Insert form
        $sql = "INSERT INTO forms (form_name, description) VALUES ('$form_name', '$description')";
        if (executeQuery($sql)) {
            $form_id = getLastInsertId();
            
            // Insert fields
            $all_success = true;
            foreach ($fields as $index => $field) {
                $label = sanitize($field['label']);
                $type = sanitize($field['type']);
                $required = isset($field['required']) ? 1 : 0;
                $placeholder = sanitize($field['placeholder'] ?? '');
                $sort_order = $index + 1;
                
                $sql = "INSERT INTO form_fields (form_id, label, type, required, placeholder, sort_order) 
                        VALUES ($form_id, '$label', '$type', $required, '$placeholder', $sort_order)";
                
                if (executeQuery($sql)) {
                    $field_id = getLastInsertId();
                    
                    // Insert options if field type requires them
                    if (in_array($type, ['dropdown', 'radio', 'checkbox']) && !empty($field['options'])) {
                        $options = explode(',', $field['options']);
                        foreach ($options as $opt_index => $option) {
                            $option = sanitize(trim($option));
                            if (!empty($option)) {
                                $sql_opt = "INSERT INTO field_options (field_id, option_text, sort_order) 
                                           VALUES ($field_id, '$option', " . ($opt_index + 1) . ")";
                                executeQuery($sql_opt);
                            }
                        }
                    }
                } else {
                    $all_success = false;
                }
            }
            
            if ($all_success) {
                $message = showSuccess('Form created successfully!');
                // Clear form by redirecting
                header("Location: create_form.php?success=1");
                exit;
            }
        } else {
            $message = showError('Error creating form!');
        }
    }
}

// Check for success message
if (isset($_GET['success'])) {
    $message = showSuccess('Form created successfully!');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Form - Admin Panel</title>
    <?php include '../styles.php'; ?>
    <style>
        .field-row {
            background: white;
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 15px;
            position: relative;
        }

        .field-row h4 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .field-controls {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .options-container {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .remove-field {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }

        .remove-field:hover {
            background: #c82333;
        }

        .checkbox-inline {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-inline input {
            width: auto;
        }

        #fields-container {
            margin-bottom: 20px;
        }

        .add-field-btn {
            margin-bottom: 30px;
        }

        .options-note {
            font-size: 12px;
            color: #666;
            font-style: italic;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📝 Create New Form</h1>
        
        <div class="nav-links">
            <a href="index.php" class="btn btn-secondary">← Back to Forms</a>
            <a href="../index.php" class="btn btn-secondary">User View</a>
        </div>

        <?php echo $message; ?>

        <form method="POST" action="" id="createForm">
            <!-- Form Basic Info -->
            <div class="field-builder">
                <h3>Form Information</h3>
                
                <div class="form-group">
                    <label>Form Name <span style="color: red;">*</span></label>
                    <input type="text" name="form_name" placeholder="e.g., Job Application Form" required>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Brief description of this form"></textarea>
                </div>
            </div>

            <!-- Fields Container -->
            <div class="field-builder">
                <h3>Form Fields</h3>
                <div id="fields-container"></div>
                
                <button type="button" class="btn btn-success add-field-btn" onclick="addField()">
                    + Add Field
                </button>
            </div>

            <button type="submit" class="btn btn-primary">💾 Create Form</button>
        </form>
    </div>

    <script>
        let fieldCount = 0;

        function addField() {
            fieldCount++;
            const container = document.getElementById('fields-container');
            
            const fieldHTML = `
                <div class="field-row" id="field-${fieldCount}">
                    <button type="button" class="remove-field" onclick="removeField(${fieldCount})">✕ Remove</button>
                    
                    <h4>Field ${fieldCount}</h4>
                    
                    <div class="field-controls">
                        <div class="form-group">
                            <label>Field Label <span style="color: red;">*</span></label>
                            <input type="text" name="fields[${fieldCount}][label]" placeholder="e.g., Full Name" required>
                        </div>

                        <div class="form-group">
                            <label>Field Type <span style="color: red;">*</span></label>
                            <select name="fields[${fieldCount}][type]" onchange="handleFieldTypeChange(${fieldCount}, this.value)" required>
                                <option value="text">Text</option>
                                <option value="email">Email</option>
                                <option value="number">Number</option>
                                <option value="date">Date</option>
                                <option value="textarea">Textarea</option>
                                <option value="dropdown">Dropdown</option>
                                <option value="radio">Radio Button</option>
                                <option value="checkbox">Checkbox</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="fields[${fieldCount}][required]" value="1">
                                Required Field
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Placeholder Text</label>
                        <input type="text" name="fields[${fieldCount}][placeholder]" placeholder="e.g., Enter your name">
                    </div>

                    <div id="options-${fieldCount}" style="display: none;">
                        <div class="options-container">
                            <label>Options <span style="color: red;">*</span></label>
                            <input type="text" name="fields[${fieldCount}][options]" placeholder="Option 1, Option 2, Option 3">
                            <div class="options-note">Separate options with commas</div>
                        </div>
                    </div>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', fieldHTML);
        }

        function removeField(fieldId) {
            const field = document.getElementById('field-' + fieldId);
            if (field) {
                field.remove();
            }
        }

        function handleFieldTypeChange(fieldId, type) {
            const optionsDiv = document.getElementById('options-' + fieldId);
            if (['dropdown', 'radio', 'checkbox'].includes(type)) {
                optionsDiv.style.display = 'block';
                optionsDiv.querySelector('input').required = true;
            } else {
                optionsDiv.style.display = 'none';
                optionsDiv.querySelector('input').required = false;
            }
        }

        // Add first field on load
        window.onload = function() {
            addField();
        };

        // Form validation
        document.getElementById('createForm').addEventListener('submit', function(e) {
            const fields = document.querySelectorAll('[id^="field-"]');
            if (fields.length === 0) {
                e.preventDefault();
                alert('Please add at least one field!');
            }
        });
    </script>
</body>
</html>
