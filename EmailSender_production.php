<?php
/**
 * Production-Ready EmailSender with PHPMailer
 * Replace the sendEmail method in EmailSender.php with this implementation
 */

// Add this at the top of the EmailSender class file, after the class declaration

private function sendEmail($account, $to, $subject, $body, $recipient_name) {
    // Check if PHPMailer is available
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    
    if (!file_exists($autoloadPath)) {
        return [
            'success' => false,
            'error' => 'PHPMailer not installed. Run: composer require phpmailer/phpmailer'
        ];
    }
    
    require_once $autoloadPath;
    
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp-mail.outlook.com';
        $mail->SMTPAuth = true;
        $mail->Username = $account['email'];
        $mail->Password = $account['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Optional: Enable verbose debug output (comment out in production)
        // $mail->SMTPDebug = 2;
        // $mail->Debugoutput = function($str, $level) {
        //     error_log("SMTP Debug level $level; message: $str");
        // };
        
        // Recipients
        $mail->setFrom($account['email'], 'Email Marketing Platform');
        $mail->addAddress($to, $recipient_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        // Alternative plain text body (good practice)
        $mail->AltBody = strip_tags(str_replace('<br>', "\n", $body));
        
        // Send
        $mail->send();
        
        return [
            'success' => true,
            'message' => "Email sent to {$to}"
        ];
        
    } catch (Exception $e) {
        // Log the error
        error_log("Email send failed to {$to}: " . $mail->ErrorInfo);
        
        return [
            'success' => false,
            'error' => $mail->ErrorInfo
        ];
    }
}

/**
 * Alternative: For Gmail SMTP (if using Gmail instead of Outlook)
 * 
 * Replace the server settings with:
 * 
 * $mail->Host = 'smtp.gmail.com';
 * $mail->SMTPAuth = true;
 * $mail->Username = $account['email'];
 * $mail->Password = $account['password']; // Use App Password if 2FA is enabled
 * $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
 * $mail->Port = 587;
 * 
 * Note: For Gmail with 2-Factor Authentication:
 * 1. Go to Google Account settings
 * 2. Security > 2-Step Verification
 * 3. App passwords
 * 4. Generate app password for 'Mail'
 * 5. Use that password instead of regular password
 */
