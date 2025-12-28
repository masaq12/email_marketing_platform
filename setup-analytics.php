<?php
/**
 * Quick Setup Script
 * This helps verify and setup the email analytics system
 */

session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$messages = [];
$errors = [];

// Check database connection
if (!$db) {
    $errors[] = "Database connection failed";
}

// Check if updates are needed
function checkTableStructure($db, $table, $column) {
    try {
        $query = "SHOW COLUMNS FROM {$table} LIKE '{$column}'";
        $stmt = $db->query($query);
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Check for tracking fields
$needsUpdate = false;
$updateStatus = [];

if ($db) {
    // Check campaign_recipients for tracking fields
    if (!checkTableStructure($db, 'campaign_recipients', 'tracking_token')) {
        $needsUpdate = true;
        $updateStatus[] = ['table' => 'campaign_recipients', 'field' => 'tracking_token', 'status' => 'missing'];
    } else {
        $updateStatus[] = ['table' => 'campaign_recipients', 'field' => 'tracking_token', 'status' => 'exists'];
    }
    
    if (!checkTableStructure($db, 'campaign_recipients', 'open_count')) {
        $needsUpdate = true;
        $updateStatus[] = ['table' => 'campaign_recipients', 'field' => 'open_count', 'status' => 'missing'];
    } else {
        $updateStatus[] = ['table' => 'campaign_recipients', 'field' => 'open_count', 'status' => 'exists'];
    }
    
    // Check for email_opens table
    try {
        $query = "SHOW TABLES LIKE 'email_opens'";
        $stmt = $db->query($query);
        if ($stmt->rowCount() == 0) {
            $needsUpdate = true;
            $updateStatus[] = ['table' => 'email_opens', 'field' => 'N/A', 'status' => 'missing'];
        } else {
            $updateStatus[] = ['table' => 'email_opens', 'field' => 'N/A', 'status' => 'exists'];
        }
    } catch (Exception $e) {
        $errors[] = "Could not check email_opens table";
    }
    
    // Check for email_link_clicks table
    try {
        $query = "SHOW TABLES LIKE 'email_link_clicks'";
        $stmt = $db->query($query);
        if ($stmt->rowCount() == 0) {
            $needsUpdate = true;
            $updateStatus[] = ['table' => 'email_link_clicks', 'field' => 'N/A', 'status' => 'missing'];
        } else {
            $updateStatus[] = ['table' => 'email_link_clicks', 'field' => 'N/A', 'status' => 'exists'];
        }
    } catch (Exception $e) {
        $errors[] = "Could not check email_link_clicks table";
    }
    
    // Check campaigns for analytics fields
    if (!checkTableStructure($db, 'campaigns', 'open_count')) {
        $needsUpdate = true;
        $updateStatus[] = ['table' => 'campaigns', 'field' => 'open_count', 'status' => 'missing'];
    } else {
        $updateStatus[] = ['table' => 'campaigns', 'field' => 'open_count', 'status' => 'exists'];
    }
}

// Check for required files
$requiredFiles = [
    'track-open.php' => 'Email open tracking',
    'track-click.php' => 'Link click tracking',
    'analytics.php' => 'Analytics dashboard',
    'classes/EmailAnalytics.php' => 'Analytics class',
    'database_updates.sql' => 'Database update script'
];

$missingFiles = [];
foreach ($requiredFiles as $file => $description) {
    if (!file_exists(__DIR__ . '/' . $file)) {
        $missingFiles[] = ['file' => $file, 'description' => $description];
    }
}

// Check PHPMailer
$hasComposer = file_exists(__DIR__ . '/vendor/autoload.php');
$hasPhpmailer = false;

if ($hasComposer) {
    require_once __DIR__ . '/vendor/autoload.php';
    $hasPhpmailer = class_exists('PHPMailer\\PHPMailer\\PHPMailer');
}

// Auto-apply database updates if requested
if (isset($_POST['apply_updates']) && $needsUpdate && $db) {
    try {
        $sql = file_get_contents(__DIR__ . '/database_updates.sql');
        
        // Split by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (empty($statement) || strpos($statement, '--') === 0) continue;
            
            try {
                $db->exec($statement);
            } catch (Exception $e) {
                // Some statements might fail if already applied, that's okay
                error_log("SQL statement failed (may be normal): " . $e->getMessage());
            }
        }
        
        $messages[] = "Database updates applied successfully! Please refresh the page.";
        
    } catch (Exception $e) {
        $errors[] = "Failed to apply updates: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Analytics Setup</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .setup-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 30px;
        }
        .status-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .status-good { border-left: 4px solid #10b981; }
        .status-warning { border-left: 4px solid #f59e0b; }
        .status-error { border-left: 4px solid #ef4444; }
        
        .check-list {
            list-style: none;
            padding: 0;
        }
        .check-list li {
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
        }
        .check-list li.good {
            background: #d1fae5;
            color: #065f46;
        }
        .check-list li.bad {
            background: #fee2e2;
            color: #991b1b;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table th,
        table td {
            padding: 10px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }
        table th {
            background: #f3f4f6;
            font-weight: 600;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.exists {
            background: #d1fae5;
            color: #065f46;
        }
        .status-badge.missing {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }
        .message.success {
            background: #d1fae5;
            color: #065f46;
        }
        .message.error {
            background: #fee2e2;
            color: #991b1b;
        }
        
        pre {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>📊 Email Analytics Setup</h1>
        
        <?php foreach ($messages as $msg): ?>
            <div class="message success">✓ <?php echo htmlspecialchars($msg); ?></div>
        <?php endforeach; ?>
        
        <?php foreach ($errors as $error): ?>
            <div class="message error">✗ <?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>
        
        <!-- Database Status -->
        <div class="status-card <?php echo $needsUpdate ? 'status-warning' : 'status-good'; ?>">
            <h2>Database Status</h2>
            
            <?php if ($needsUpdate): ?>
                <p><strong>⚠ Database updates required</strong></p>
                <p>The following database changes are needed for email tracking:</p>
                
                <table>
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th>Field/Component</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($updateStatus as $status): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($status['table']); ?></td>
                                <td><?php echo htmlspecialchars($status['field']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $status['status']; ?>">
                                        <?php echo $status['status'] == 'exists' ? '✓ Exists' : '✗ Missing'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <form method="POST">
                    <button type="submit" name="apply_updates" class="btn btn-primary" 
                            onclick="return confirm('Apply database updates now?')">
                        Apply Database Updates
                    </button>
                </form>
                
                <p style="margin-top: 15px; font-size: 14px; color: #6b7280;">
                    Or manually run: <code>database_updates.sql</code> in phpMyAdmin
                </p>
            <?php else: ?>
                <p><strong>✓ Database is up to date</strong></p>
                <p>All required tables and fields are present.</p>
            <?php endif; ?>
        </div>
        
        <!-- Required Files -->
        <div class="status-card <?php echo empty($missingFiles) ? 'status-good' : 'status-error'; ?>">
            <h2>Required Files</h2>
            
            <?php if (empty($missingFiles)): ?>
                <p><strong>✓ All required files are present</strong></p>
            <?php else: ?>
                <p><strong>✗ Missing files detected</strong></p>
                <ul class="check-list">
                    <?php foreach ($missingFiles as $file): ?>
                        <li class="bad">
                            ✗ <strong><?php echo htmlspecialchars($file['file']); ?></strong>
                            - <?php echo htmlspecialchars($file['description']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        
        <!-- PHPMailer Status -->
        <div class="status-card <?php echo $hasPhpmailer ? 'status-good' : 'status-warning'; ?>">
            <h2>PHPMailer Status</h2>
            
            <?php if ($hasPhpmailer): ?>
                <p><strong>✓ PHPMailer is installed and ready</strong></p>
            <?php else: ?>
                <p><strong>⚠ PHPMailer not installed</strong></p>
                <p>PHPMailer is required to send emails. Install it using:</p>
                <pre>cd <?php echo __DIR__; ?>
composer require phpmailer/phpmailer</pre>
            <?php endif; ?>
        </div>
        
        <!-- Next Steps -->
        <div class="status-card status-good">
            <h2>Next Steps</h2>
            
            <ol style="line-height: 2;">
                <li>
                    <?php if ($needsUpdate): ?>
                        ⚠ Apply database updates (see above)
                    <?php else: ?>
                        ✓ Database updates applied
                    <?php endif; ?>
                </li>
                <li>
                    <?php if ($hasPhpmailer): ?>
                        ✓ PHPMailer installed
                    <?php else: ?>
                        ⚠ Install PHPMailer
                    <?php endif; ?>
                </li>
                <li>
                    <a href="accounts.php">Configure Outlook accounts</a> with valid credentials
                </li>
                <li>
                    <a href="test-email-v2.php">Test email sending</a>
                </li>
                <li>
                    <a href="campaigns.php">Create and send a campaign</a>
                </li>
                <li>
                    View analytics after sending
                </li>
            </ol>
        </div>
        
        <div style="margin-top: 30px;">
            <a href="campaigns.php" class="btn btn-primary">Go to Campaigns</a>
            <a href="test-email-v2.php" class="btn btn-secondary" style="margin-left: 10px;">Test Email</a>
            <a href="INSTALLATION_GUIDE.md" class="btn btn-secondary" style="margin-left: 10px;">View Guide</a>
        </div>
    </div>
</body>
</html>
