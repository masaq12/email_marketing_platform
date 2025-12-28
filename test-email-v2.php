<?php
/**
 * Test Email Sending with PHPMailer
 * This file helps diagnose email sending issues
 */

require_once 'config/database.php';

// Check if PHPMailer is available
$phpmailerPath = __DIR__ . '/vendor/autoload.php';
$hasComposer = file_exists($phpmailerPath);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Test</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .test-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .status-box {
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
            border-left: 4px solid;
        }
        .status-success {
            background: #d1fae5;
            border-color: #10b981;
            color: #065f46;
        }
        .status-error {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }
        .status-warning {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }
        .status-info {
            background: #dbeafe;
            border-color: #3b82f6;
            color: #1e40af;
        }
        .test-form {
            margin-top: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #374151;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn {
            padding: 12px 24px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        .btn:hover {
            background: #2563eb;
        }
        pre {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>Email Configuration Diagnostic</h1>
        
        <?php
        $database = new Database();
        $db = $database->getConnection();
        
        // Check database connection
        if ($db) {
            echo '<div class="status-box status-success">✓ Database connection successful</div>';
        } else {
            echo '<div class="status-box status-error">✗ Database connection failed</div>';
            exit;
        }
        
        // Check Outlook accounts
        $query = "SELECT * FROM outlook_accounts WHERE is_active = 1";
        $stmt = $db->query($query);
        $accounts = $stmt->fetchAll();
        
        if (count($accounts) > 0) {
            echo '<div class="status-box status-success">✓ Found ' . count($accounts) . ' active Outlook account(s)</div>';
            echo '<div class="status-box status-info">';
            echo '<strong>Active Accounts:</strong><br>';
            foreach ($accounts as $account) {
                echo '• ' . htmlspecialchars($account['email']) . ' (Daily limit: ' . $account['daily_limit'] . ', Sent today: ' . $account['sent_today'] . ')<br>';
            }
            echo '</div>';
        } else {
            echo '<div class="status-box status-warning">⚠ No active Outlook accounts found. Please add accounts to the database.</div>';
        }
        
        // Check PHPMailer
        if ($hasComposer) {
            echo '<div class="status-box status-success">✓ Composer autoloader found</div>';
            require_once $phpmailerPath;
            
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                echo '<div class="status-box status-success">✓ PHPMailer library is available</div>';
            } else {
                echo '<div class="status-box status-error">✗ PHPMailer class not found. Run: composer require phpmailer/phpmailer</div>';
            }
        } else {
            echo '<div class="status-box status-error">✗ Composer autoloader not found at: ' . $phpmailerPath . '</div>';
            echo '<div class="status-box status-info">';
            echo '<strong>To install PHPMailer:</strong><br>';
            echo '1. Install Composer if you haven\'t: <a href="https://getcomposer.org/" target="_blank">https://getcomposer.org/</a><br>';
            echo '2. Run in terminal: <code>cd ' . __DIR__ . '</code><br>';
            echo '3. Run: <code>composer require phpmailer/phpmailer</code><br>';
            echo '</div>';
        }
        
        // Check PHP mail configuration
        echo '<div class="status-box status-info">';
        echo '<strong>PHP Mail Configuration:</strong><br>';
        echo '• SMTP: ' . (ini_get('SMTP') ?: 'Not configured') . '<br>';
        echo '• smtp_port: ' . (ini_get('smtp_port') ?: 'Not configured') . '<br>';
        echo '• sendmail_from: ' . (ini_get('sendmail_from') ?: 'Not configured') . '<br>';
        echo '</div>';
        
        // Test form
        if ($hasComposer && class_exists('PHPMailer\\PHPMailer\\PHPMailer') && count($accounts) > 0):
        ?>
        
        <hr style="margin: 30px 0; border: none; border-top: 2px solid #e5e7eb;">
        
        <h2>Send Test Email</h2>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test'])) {
            $testRecipient = $_POST['test_recipient'];
            $testSubject = $_POST['test_subject'];
            $testBody = $_POST['test_body'];
            
            
            
            $account = $accounts[0]; // Use first account
            
            $mail = new PHPMailer(true);
            
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                // $mail->Host = 'smtp-mail.outlook.com';
                $mail->SMTPAuth = true;
                $mail->Username = $account['email'];
                $mail->Password = $account['password']; // Note: Should be encrypted in production
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                $mail->SMTPDebug = 2; // or SMTP::DEBUG_SERVER if imported
                $mail->Debugoutput = 'html';

                
                // Recipients
                $mail->setFrom($account['email']);
                $mail->addAddress($testRecipient);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = $testSubject;
                $mail->Body = nl2br($testBody);
                
                $mail->send();
                echo '<div class="status-box status-success">✓ Test email sent successfully to ' . htmlspecialchars($testRecipient) . '!</div>';
            } catch (Exception $e) {
                echo '<div class="status-box status-error">✗ Failed to send email: ' . $mail->ErrorInfo . '</div>';
            }
        }
        ?>
        
        <form method="POST" class="test-form">
            <div class="form-group">
                <label>Recipient Email:</label>
                <input type="email" name="test_recipient" required value="saliniangappan11@gmail.com">
            </div>
            
            <div class="form-group">
                <label>Subject:</label>
                <input type="text" name="test_subject" required value="Test Email from Email Marketing Platform">
            </div>
            
            <div class="form-group">
                <label>Message:</label>
                <textarea name="test_body" rows="5" required>This is a test email sent from the Email Marketing MVP platform.

If you receive this, the email configuration is working correctly!</textarea>
            </div>
            
            <button type="submit" name="send_test" class="btn">Send Test Email</button>
        </form>
        
        <?php endif; ?>
        
        <hr style="margin: 30px 0; border: none; border-top: 2px solid #e5e7eb;">
        
        <h2>Summary</h2>
        <div class="status-box status-info">
            <?php if ($hasComposer && class_exists('PHPMailer\\PHPMailer\\PHPMailer') && count($accounts) > 0): ?>
                <strong>✓ Email system is ready!</strong><br>
                Your email marketing system is properly configured. You can now send campaigns.
            <?php else: ?>
                <strong>⚠ Action required:</strong><br>
                <?php if (!$hasComposer || !class_exists('PHPMailer\\PHPMailer\\PHPMailer')): ?>
                    • Install PHPMailer using Composer<br>
                <?php endif; ?>
                <?php if (count($accounts) == 0): ?>
                    • Add Outlook accounts to the database<br>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 20px;">
            <a href="campaigns.php" class="btn">Back to Campaigns</a>
            <a href="accounts.php" class="btn" style="background: #6b7280; margin-left: 10px;">Manage Accounts</a>
        </div>
    </div>
</body>
</html>
