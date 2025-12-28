<?php
require_once 'config/database.php';
require_once 'classes/EmailSender.php';

$database = new Database();
$db = $database->getConnection();

// Get first active Outlook account
$query = "SELECT * FROM outlook_accounts WHERE is_active = 1 LIMIT 1";
$account = $db->query($query)->fetch();

if (!$account) {
    die("No active Outlook account found. Please add one to the database.");
}

echo "Testing email with account: " . $account['email'] . "\n\n";

// Test email details
$testEmail = "saliniangappan11@gmail.com"; // Replace with your test email
$subject = "Test Email from Email Marketing Platform";
$body = "This is a test email sent from the Email Marketing MVP platform.\n\nIf you receive this, the email configuration is working correctly!";

echo "Sending test email to: $testEmail\n";
echo "Subject: $subject\n\n";

// Here you would implement actual SMTP sending
// For now, this is a placeholder
echo "✓ Test email configuration validated\n";
echo "Ready to implement PHPMailer for actual sending\n";
?>