<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Email Marketing Platform</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .setup-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 800px;
            width: 100%;
            padding: 3rem;
        }
        h1 {
            color: #2d3748;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        .status {
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .status.warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        .steps {
            margin: 2rem 0;
        }
        .step {
            padding: 1rem;
            margin: 1rem 0;
            background: #f7fafc;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .step h3 {
            color: #2d3748;
            margin-bottom: 0.5rem;
        }
        .step code {
            background: #2d3748;
            color: #fff;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: transform 0.3s;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        pre {
            background: #2d3748;
            color: #fff;
            padding: 1rem;
            border-radius: 6px;
            overflow-x: auto;
            margin: 1rem 0;
        }
        ul {
            list-style-position: inside;
            margin: 0.5rem 0;
        }
        li {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>📧 Email Marketing Platform Setup</h1>
        
        <?php
        // Check if database file exists
        $dbFile = 'database.sql';
        $configFile = 'config/database.php';
        
        // Check database connection
        $dbConnected = false;
        $dbExists = false;
        $errorMsg = '';
        
        try {
            require_once $configFile;
            $database = new Database();
            $conn = $database->getConnection();
            
            if ($conn) {
                $dbConnected = true;
                
                // Check if tables exist
                $result = $conn->query("SHOW TABLES LIKE 'leads'");
                if ($result && $result->rowCount() > 0) {
                    $dbExists = true;
                }
            }
        } catch (Exception $e) {
            $errorMsg = $e->getMessage();
        }
        ?>
        
        <?php if ($dbConnected && $dbExists): ?>
            <div class="status success">
                <strong>✓ Setup Complete!</strong><br>
                Your database is configured and ready to use.
            </div>
            
            <div class="actions">
                <a href="index.php" class="btn">Go to Dashboard</a>
                <a href="leads.php" class="btn btn-secondary">Manage Leads</a>
            </div>
            
        <?php elseif ($dbConnected && !$dbExists): ?>
            <div class="status warning">
                <strong>⚠ Database Connected, Tables Missing</strong><br>
                The database connection works, but tables haven't been created yet.
            </div>
            
            <div class="steps">
                <div class="step">
                    <h3>Option 1: Import via phpMyAdmin</h3>
                    <ul>
                        <li>Open phpMyAdmin: <code>http://localhost/phpmyadmin</code></li>
                        <li>Create database: <code>email_marketing_mvp</code></li>
                        <li>Select the database</li>
                        <li>Click "Import" tab</li>
                        <li>Choose file: <code><?php echo realpath($dbFile); ?></code></li>
                        <li>Click "Go"</li>
                    </ul>
                </div>
                
                <div class="step">
                    <h3>Option 2: Command Line</h3>
                    <pre>mysql -u root -p email_marketing_mvp < database.sql</pre>
                </div>
            </div>
            
            <div class="actions">
                <button onclick="location.reload()" class="btn">Check Again</button>
            </div>
            
        <?php else: ?>
            <div class="status error">
                <strong>✗ Database Connection Failed</strong><br>
                <?php echo $errorMsg ? 'Error: ' . htmlspecialchars($errorMsg) : 'Cannot connect to database'; ?>
            </div>
            
            <div class="steps">
                <div class="step">
                    <h3>Step 1: Start XAMPP Services</h3>
                    <ul>
                        <li>Open XAMPP Control Panel</li>
                        <li>Start Apache</li>
                        <li>Start MySQL</li>
                    </ul>
                </div>
                
                <div class="step">
                    <h3>Step 2: Create Database</h3>
                    <ul>
                        <li>Open phpMyAdmin: <code>http://localhost/phpmyadmin</code></li>
                        <li>Create new database: <code>email_marketing_mvp</code></li>
                        <li>Set collation to: <code>utf8mb4_general_ci</code></li>
                    </ul>
                </div>
                
                <div class="step">
                    <h3>Step 3: Import Database Schema</h3>
                    <ul>
                        <li>Select the <code>email_marketing_mvp</code> database</li>
                        <li>Click "Import" tab</li>
                        <li>Choose file: <code><?php echo realpath($dbFile); ?></code></li>
                        <li>Click "Go" to import</li>
                    </ul>
                </div>
                
                <div class="step">
                    <h3>Step 4: Verify Configuration</h3>
                    <p>Check your database credentials in <code>config/database.php</code>:</p>
                    <pre>private $host = "localhost";
private $db_name = "email_marketing_mvp";
private $username = "root";
private $password = "";</pre>
                </div>
            </div>
            
            <div class="actions">
                <button onclick="location.reload()" class="btn">Check Again</button>
            </div>
        <?php endif; ?>
        
        <div class="step" style="margin-top: 2rem;">
            <h3>📚 Quick Start Guide</h3>
            <ul>
                <li><strong>Dashboard:</strong> View stats and recent campaigns</li>
                <li><strong>Leads:</strong> Add and manage contacts</li>
                <li><strong>Web Scraper:</strong> Extract emails from websites</li>
                <li><strong>Campaigns:</strong> Create and send email campaigns</li>
                <li><strong>Accounts:</strong> Manage Outlook sender accounts</li>
            </ul>
        </div>
        
        <div class="step">
            <h3>🔐 Important Notes</h3>
            <ul>
                <li>This is an MVP with mocked email sending</li>
                <li>For production, implement real SMTP with PHPMailer</li>
                <li>Add proper authentication before deploying</li>
                <li>Encrypt passwords properly (current: base64)</li>
                <li>Review README.md for detailed documentation</li>
            </ul>
        </div>
    </div>
</body>
</html>
