<?php
/**
 * ONE-CLICK DATABASE SETUP
 * Run this file once: http://localhost/Job/setup.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial; padding: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: #28a745; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 10px 10px 0; }
        .btn:hover { background: #5568d3; }
        ul { line-height: 2; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Database Setup</h1>";

// Step 1: Connect to MySQL
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = @new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    echo "<div class='error'>❌ Connection failed: " . $conn->connect_error . "</div>";
    echo "<div class='info'>Please make sure XAMPP/MySQL is running!</div>";
    echo "</div></body></html>";
    exit;
}

echo "<div class='success'>✓ Connected to MySQL successfully!</div>";

// Step 2: Create Database
$sql = "CREATE DATABASE IF NOT EXISTS dynamic_forms CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✓ Database 'dynamic_forms' created successfully!</div>";
} else {
    echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
}

// Step 3: Select Database
$conn->select_db('dynamic_forms');
echo "<div class='success'>✓ Selected database 'dynamic_forms'</div>";

// Step 4: Read and Execute SQL File
$sql_file = __DIR__ . '/database.sql';
if (!file_exists($sql_file)) {
    echo "<div class='error'>❌ database.sql file not found!</div>";
    echo "</div></body></html>";
    exit;
}

$sql_content = file_get_contents($sql_file);

// Remove comments and split queries
$sql_content = preg_replace('/--.*$/m', '', $sql_content);
$queries = array_filter(array_map('trim', explode(';', $sql_content)));

echo "<h3>📊 Executing SQL Queries...</h3>";

$success = 0;
$failed = 0;

foreach ($queries as $query) {
    if (empty($query) || strlen($query) < 5) continue;
    
    if ($conn->query($query) === TRUE) {
        $success++;
    } else {
        // Ignore DROP TABLE errors
        if (strpos($query, 'DROP TABLE') === false) {
            $failed++;
            echo "<div class='error'>Query failed: " . substr($query, 0, 50) . "... - " . $conn->error . "</div>";
        }
    }
}

echo "<div class='success'>✓ Successfully executed $success queries</div>";
if ($failed > 0) {
    echo "<div class='error'>⚠ $failed queries failed</div>";
}

// Step 5: Verify Tables
$result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

echo "<h3>📋 Tables Created:</h3><ul>";
foreach ($tables as $table) {
    $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc()['cnt'];
    echo "<li>✓ <strong>$table</strong> ($count rows)</li>";
}
echo "</ul>";

// Step 6: Summary
$forms_count = $conn->query("SELECT COUNT(*) as cnt FROM forms")->fetch_assoc()['cnt'];
$fields_count = $conn->query("SELECT COUNT(*) as cnt FROM form_fields")->fetch_assoc()['cnt'];
$responses_count = $conn->query("SELECT COUNT(*) as cnt FROM form_responses")->fetch_assoc()['cnt'];

echo "<div class='success'>
    <h3>✅ Setup Complete!</h3>
    <ul>
        <li><strong>$forms_count</strong> sample forms loaded</li>
        <li><strong>$fields_count</strong> form fields configured</li>
        <li><strong>$responses_count</strong> sample responses available</li>
    </ul>
</div>";

$conn->close();

echo "<h3>🚀 Next Steps:</h3>
<a href='index.php' class='btn'>👁️ View User Interface</a>
<a href='admin/index.php' class='btn'>🔧 Open Admin Panel</a>

<div class='info' style='margin-top: 30px;'>
    <strong>Note:</strong> You can safely delete this setup.php file after setup is complete.
</div>

</div></body></html>";
?>
