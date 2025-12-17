<?php
require_once '../config.php';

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

// Fetch all responses for this form
$responses = fetchAll("
    SELECT fr.*, u.username, u.email 
    FROM form_responses fr
    LEFT JOIN users u ON fr.user_id = u.id
    WHERE fr.form_id = $form_id
    ORDER BY fr.submitted_at DESC
");

// Fetch form fields
$fields = fetchAll("
    SELECT * FROM form_fields 
    WHERE form_id = $form_id 
    ORDER BY sort_order
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Responses - <?php echo htmlspecialchars($form['form_name']); ?></title>
    <?php include '../styles.php'; ?>
    <style>
        .response-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .response-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 20px;
        }

        .response-meta {
            color: #666;
            font-size: 14px;
        }

        .field-value-row {
            display: grid;
            grid-template-columns: 200px 1fr;
            gap: 20px;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .field-value-row:last-child {
            border-bottom: none;
        }

        .field-label {
            font-weight: 600;
            color: #333;
        }

        .field-value {
            color: #666;
        }

        .no-responses {
            text-align: center;
            padding: 60px;
            background: #f8f9fa;
            border-radius: 8px;
            color: #999;
        }

        .export-btn {
            margin-left: 10px;
        }

        .response-number {
            background: #667eea;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 View Responses: <?php echo htmlspecialchars($form['form_name']); ?></h1>
        
        <div class="nav-links">
            <a href="index.php" class="btn btn-secondary">← Back to Forms</a>
            <a href="create_form.php" class="btn btn-success">➕ Create New Form</a>
        </div>

        <div class="alert alert-info">
            <strong>Form Description:</strong> <?php echo htmlspecialchars($form['description']); ?><br>
            <strong>Total Fields:</strong> <?php echo count($fields); ?><br>
            <strong>Total Responses:</strong> <?php echo count($responses); ?>
        </div>

        <?php if (empty($responses)): ?>
            <div class="no-responses">
                <div style="font-size: 64px; opacity: 0.3;">📭</div>
                <h3>No Responses Yet</h3>
                <p>This form hasn't received any submissions yet.</p>
                <a href="../form.php?form_id=<?php echo $form_id; ?>" class="btn">Fill This Form</a>
            </div>
        <?php else: ?>
            <h2>All Responses (<?php echo count($responses); ?>)</h2>
            
            <?php foreach ($responses as $index => $response): ?>
                <?php
                // Fetch all values for this response
                $values = fetchAll("
                    SELECT frv.*, ff.label, ff.type 
                    FROM form_response_values frv
                    JOIN form_fields ff ON frv.field_id = ff.id
                    WHERE frv.response_id = {$response['id']}
                    ORDER BY ff.sort_order
                ");
                ?>
                
                <div class="response-card">
                    <div class="response-header">
                        <div>
                            <span class="response-number">#<?php echo $index + 1; ?></span>
                            <strong style="margin-left: 15px;">
                                <?php echo htmlspecialchars($response['username'] ?? 'Unknown User'); ?>
                            </strong>
                            <?php if ($response['email']): ?>
                                <span style="color: #666; margin-left: 10px;">
                                    (<?php echo htmlspecialchars($response['email']); ?>)
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="response-meta">
                            Submitted: <?php echo date('M d, Y - H:i', strtotime($response['submitted_at'])); ?>
                        </div>
                    </div>

                    <?php if (empty($values)): ?>
                        <p style="color: #999; font-style: italic;">No data available for this response.</p>
                    <?php else: ?>
                        <?php foreach ($values as $value): ?>
                            <div class="field-value-row">
                                <div class="field-label">
                                    <?php echo htmlspecialchars($value['label']); ?>:
                                </div>
                                <div class="field-value">
                                    <?php 
                                    $display_value = htmlspecialchars($value['value']);
                                    
                                    // Format based on field type
                                    if ($value['type'] === 'date' && !empty($value['value'])) {
                                        $display_value = date('F d, Y', strtotime($value['value']));
                                    } elseif ($value['type'] === 'textarea') {
                                        $display_value = nl2br($display_value);
                                    } elseif ($value['type'] === 'checkbox') {
                                        // Highlight checkbox values
                                        $display_value = '<span class="badge badge-success">' . $display_value . '</span>';
                                    }
                                    
                                    echo $display_value ?: '<em style="color: #999;">No answer</em>';
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <!-- Export/Summary Section -->
            <div style="margin-top: 40px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <h3>📈 Response Summary</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Response #</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Submitted At</th>
                            <th>Fields Filled</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($responses as $index => $response): ?>
                            <?php
                            $value_count = fetchSingle("SELECT COUNT(*) as count FROM form_response_values WHERE response_id = {$response['id']}")['count'];
                            ?>
                            <tr>
                                <td><strong>#<?php echo $index + 1; ?></strong></td>
                                <td><?php echo htmlspecialchars($response['username'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($response['email'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($response['submitted_at'])); ?></td>
                                <td><span class="badge badge-info"><?php echo $value_count; ?> / <?php echo count($fields); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
