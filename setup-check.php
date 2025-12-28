<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Verification - Email Marketing MVP</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 3rem;
        }
        
        h1 {
            color: #2d3748;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }
        
        .subtitle {
            color: #718096;
            margin-bottom: 2rem;
        }
        
        .check-item {
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .check-item.success {
            background: #c6f6d5;
            border-left: 4px solid #38a169;
        }
        
        .check-item.error {
            background: #fed7d7;
            border-left: 4px solid #e53e3e;
        }
        
        .check-item.warning {
            background: #fef5e7;
            border-left: 4px solid #f59e0b;
        }
        
        .icon {
            font-size: 1.5rem;
        }
        
        .info {
            flex: 1;
        }
        
        .info strong {
            display: block;
            color: #2d3748;
            margin-bottom: 0.25rem;
        }
        
        .info small {
            color: #718096;
        }
        
        .section {
            margin: 2rem 0;
            padding: 1.5rem;
            background: #f7fafc;
            border-radius: 8px;
        }
        
        .section h2 {
            color: #2d3748;
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 1rem;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        
        table th,
        table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        table th {
            background: #edf2f7;
            color: #4a5568;
            font-weight: 600;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }
        
        .stat-card {
            padding: 1rem;
            background: white;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }
        
        .stat-label {
            color: #718096;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Email Marketing MVP - Setup Verification</h1>
        <p class="subtitle">Checking system configuration and database setup</p>
        
        <?php
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        
        $checks = [];
        $errors = [];
        $warnings = [];
        
        // Check 1: Database Connection
        try {
            require_once 'config/database.php';
            $database = new Database();
            $db = $database->getConnection();
            $checks[] = ['type' => 'success', 'title' => 'Database Connection', 'message' => 'Successfully connected to database'];
        } catch (Exception $e) {
            $checks[] = ['type' => 'error', 'title' => 'Database Connection', 'message' => 'Failed: ' . $e->getMessage()];
            $errors[] = 'Database connection failed';
        }
        
        if (!empty($db)) {
            // Check 2: Required Tables
            $requiredTables = ['leads', 'campaigns', 'outlook_accounts', 'campaign_recipients', 'users', 'lead_contacts', 'email_analytics'];
            $existingTables = [];
            
            $result = $db->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $existingTables[] = $row[0];
            }
            
            $missingTables = array_diff($requiredTables, $existingTables);
            
            if (empty($missingTables)) {
                $checks[] = ['type' => 'success', 'title' => 'Database Tables', 'message' => 'All required tables exist (' . count($requiredTables) . ' tables)'];
            } else {
                $checks[] = ['type' => 'error', 'title' => 'Database Tables', 'message' => 'Missing tables: ' . implode(', ', $missingTables)];
                $errors[] = 'Run database.sql or migration.sql';
            }
            
            // Check 3: Email Column Nullable
            try {
                $result = $db->query("DESCRIBE leads");
                $columns = $result->fetchAll(PDO::FETCH_ASSOC);
                $emailColumn = array_filter($columns, function($col) { return $col['Field'] === 'email'; });
                $emailColumn = reset($emailColumn);
                
                if ($emailColumn && $emailColumn['Null'] === 'YES') {
                    $checks[] = ['type' => 'success', 'title' => 'Email Column', 'message' => 'Email column is nullable (supports leads without email)'];
                } else {
                    $checks[] = ['type' => 'warning', 'title' => 'Email Column', 'message' => 'Email column should be nullable. Run migration.sql'];
                    $warnings[] = 'Email column needs update';
                }
            } catch (Exception $e) {
                $checks[] = ['type' => 'error', 'title' => 'Email Column Check', 'message' => 'Failed to check: ' . $e->getMessage()];
            }
            
            // Check 4: Users Table
            try {
                $userCount = $db->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
                if ($userCount > 0) {
                    $checks[] = ['type' => 'success', 'title' => 'Users Table', 'message' => "$userCount user(s) found. Login system ready."];
                } else {
                    $checks[] = ['type' => 'warning', 'title' => 'Users Table', 'message' => 'No users found. Run migration.sql to create admin user'];
                    $warnings[] = 'No users in database';
                }
            } catch (Exception $e) {
                $checks[] = ['type' => 'error', 'title' => 'Users Table', 'message' => 'Table missing or error: ' . $e->getMessage()];
            }
            
            // Check 5: Lead Contacts Table
            try {
                $contactCount = $db->query("SELECT COUNT(*) as count FROM lead_contacts")->fetch()['count'];
                $checks[] = ['type' => 'success', 'title' => 'Lead Contacts Table', 'message' => "Multiple contacts support ready ($contactCount additional contacts)"];
            } catch (Exception $e) {
                $checks[] = ['type' => 'error', 'title' => 'Lead Contacts Table', 'message' => 'Table missing. Run migration.sql'];
            }
            
            // Check 6: Session Support
            if (session_status() === PHP_SESSION_ACTIVE || session_start()) {
                $checks[] = ['type' => 'success', 'title' => 'PHP Sessions', 'message' => 'Session support enabled'];
            } else {
                $checks[] = ['type' => 'error', 'title' => 'PHP Sessions', 'message' => 'Session support not available'];
                $errors[] = 'Enable sessions in php.ini';
            }
            
            // Check 7: File Permissions
            if (is_writable(__DIR__)) {
                $checks[] = ['type' => 'success', 'title' => 'File Permissions', 'message' => 'Directory is writable'];
            } else {
                $checks[] = ['type' => 'warning', 'title' => 'File Permissions', 'message' => 'Directory may not be writable'];
            }
        }
        
        // Display checks
        foreach ($checks as $check) {
            echo '<div class="check-item ' . $check['type'] . '">';
            echo '<div class="icon">';
            if ($check['type'] === 'success') echo '✅';
            elseif ($check['type'] === 'error') echo '❌';
            else echo '⚠️';
            echo '</div>';
            echo '<div class="info">';
            echo '<strong>' . htmlspecialchars($check['title']) . '</strong>';
            echo '<small>' . htmlspecialchars($check['message']) . '</small>';
            echo '</div>';
            echo '</div>';
        }
        ?>
        
        <?php if (!empty($db)): ?>
        <div class="section">
            <h2>📊 Database Statistics</h2>
            <div class="stats">
                <?php
                try {
                    $stats = [
                        'Leads' => $db->query("SELECT COUNT(*) as count FROM leads")->fetch()['count'],
                        'Campaigns' => $db->query("SELECT COUNT(*) as count FROM campaigns")->fetch()['count'],
                        'Emails Sent' => $db->query("SELECT COUNT(*) as count FROM campaign_recipients WHERE status = 'sent'")->fetch()['count'],
                        'Outlook Accounts' => $db->query("SELECT COUNT(*) as count FROM outlook_accounts")->fetch()['count'],
                    ];
                    
                    foreach ($stats as $label => $value) {
                        echo '<div class="stat-card">';
                        echo '<div class="stat-value">' . number_format($value) . '</div>';
                        echo '<div class="stat-label">' . $label . '</div>';
                        echo '</div>';
                    }
                } catch (Exception $e) {
                    echo '<p>Unable to fetch statistics: ' . $e->getMessage() . '</p>';
                }
                ?>
            </div>
        </div>
        
        <div class="section">
            <h2>📋 System Information</h2>
            <table>
                <tr>
                    <th>Component</th>
                    <th>Value</th>
                </tr>
                <tr>
                    <td>PHP Version</td>
                    <td><?php echo PHP_VERSION; ?></td>
                </tr>
                <tr>
                    <td>Server Software</td>
                    <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                </tr>
                <tr>
                    <td>Document Root</td>
                    <td><?php echo $_SERVER['DOCUMENT_ROOT']; ?></td>
                </tr>
                <tr>
                    <td>Current Directory</td>
                    <td><?php echo __DIR__; ?></td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
        
        <?php if (empty($errors)): ?>
        <div class="section" style="text-align: center;">
            <h2>✅ Setup Complete!</h2>
            <p>All checks passed. Your Email Marketing MVP is ready to use.</p>
            <a href="login.php" class="btn">Go to Login Page</a>
            <p style="margin-top: 1rem; color: #718096; font-size: 0.875rem;">
                Default credentials: <strong>admin</strong> / <strong>admin123</strong>
            </p>
        </div>
        <?php else: ?>
        <div class="section">
            <h2>⚠️ Action Required</h2>
            <p style="margin-bottom: 1rem;">Please fix the following issues:</p>
            <ul style="margin-left: 2rem; color: #742a2a;">
                <?php foreach ($errors as $error): ?>
                <li style="margin: 0.5rem 0;"><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <p style="margin-top: 1rem;">
                <strong>Quick Fix:</strong> Run the following command in your database:
            </p>
            <pre style="background: #2d3748; color: #fff; padding: 1rem; border-radius: 8px; overflow-x: auto;">mysql -u root -p email_marketing_mvp &lt; migration.sql</pre>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📚 Next Steps</h2>
            <ol style="margin-left: 2rem; color: #4a5568; line-height: 2;">
                <li>Read <code>FIXES_README.md</code> for all changes and features</li>
                <li>Review <code>TESTING_OUTLOOK.md</code> for email setup</li>
                <li>Login to the platform using default credentials</li>
                <li>Change the admin password after first login</li>
                <li>Configure Outlook accounts in the Accounts section</li>
                <li>Start adding leads and creating campaigns!</li>
            </ol>
        </div>
    </div>
</body>
</html>
