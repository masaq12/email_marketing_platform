<?php
require_once 'OutlookAccount.php';

class EmailSender {
    private $conn;
    private $outlookAccount;
    private $trackingDomain;

    public function __construct($db) {
        $this->conn = $db;
        $this->outlookAccount = new OutlookAccount($db);
        // Set your tracking domain (adjust based on your setup)
        $this->trackingDomain = 'http://' . $_SERVER['HTTP_HOST'];
    }
    
    /**
     * Generate unique tracking token for recipient
     */
    private function generateTrackingToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Add tracking pixel to email body
     */
    private function addTrackingPixel($body, $trackingToken) {
        $trackingUrl = $this->trackingDomain . '/track-open.php?t=' . $trackingToken;
        $trackingPixel = '<img src="' . $trackingUrl . '" width="1" height="1" alt="" style="display:none;" />';
        
        // Add tracking pixel at the end of the email
        return $body . "\n\n" . $trackingPixel;
    }
    
    /**
     * Wrap links in email with tracking redirects
     */
    private function wrapLinksWithTracking($body, $trackingToken) {
        // Convert plain text body to HTML if needed
        $isHtml = (stripos($body, '<html') !== false || stripos($body, '<body') !== false);
        
        if (!$isHtml) {
            // Convert line breaks to <br> tags for plain text
            $body = nl2br($body);
        }
        
        // Regex to find URLs (both in href attributes and plain text)
        $pattern = '/(?:href=["\']([^"\'>]+)["\'])|(?<!href=["\'])(https?:\/\/[^\s<>"]+)/i';
        
        $body = preg_replace_callback($pattern, function($matches) use ($trackingToken) {
            if (!empty($matches[1])) {
                // URL in href attribute
                $url = $matches[1];
                $encodedUrl = base64_encode($url);
                $trackingUrl = $this->trackingDomain . '/track-click.php?t=' . $trackingToken . '&url=' . urlencode($encodedUrl);
                return 'href="' . $trackingUrl . '"';
            } else if (!empty($matches[2])) {
                // Plain text URL
                $url = $matches[2];
                $encodedUrl = base64_encode($url);
                $trackingUrl = $this->trackingDomain . '/track-click.php?t=' . $trackingToken . '&url=' . urlencode($encodedUrl);
                return '<a href="' . $trackingUrl . '">' . $url . '</a>';
            }
            return $matches[0];
        }, $body);
        
        return $body;
    }

    public function sendCampaign($campaign_id) {
        // Get campaign details
        $campaignQuery = "SELECT * FROM campaigns WHERE id = :id";
        $stmt = $this->conn->prepare($campaignQuery);
        $stmt->bindParam(":id", $campaign_id);
        $stmt->execute();
        $campaign = $stmt->fetch();

        if (!$campaign) {
            return ['success' => false, 'message' => 'Campaign not found'];
        }

        // Update campaign status
        $updateQuery = "UPDATE campaigns SET status = 'sending' WHERE id = :id";
        $stmt = $this->conn->prepare($updateQuery);
        $stmt->bindParam(":id", $campaign_id);
        $stmt->execute();

        // Get pending recipients
        $recipientsQuery = "SELECT cr.*, l.email as recipient_email, l.name as recipient_name
                           FROM campaign_recipients cr
                           JOIN leads l ON cr.lead_id = l.id
                           WHERE cr.campaign_id = :campaign_id AND cr.status = 'pending'";
        
        $stmt = $this->conn->prepare($recipientsQuery);
        $stmt->bindParam(":campaign_id", $campaign_id);
        $stmt->execute();
        $recipients = $stmt->fetchAll();

        $sent_count = 0;
        $failed_count = 0;

        foreach ($recipients as $recipient) {
            // Get available Outlook account
            $account = $this->outlookAccount->getAvailableAccount();
            
            if (!$account) {
                // No available accounts, pause campaign
                $this->updateCampaignStatus($campaign_id, 'paused');
                break;
            }
            
            // Generate tracking token for this recipient
            $trackingToken = $this->generateTrackingToken();
            
            // Update recipient with tracking token
            $this->updateRecipientTrackingToken($recipient['id'], $trackingToken);
            
            // Prepare email body with personalization
            $personalizedBody = str_replace('{{name}}', $recipient['recipient_name'], $campaign['body']);
            
            // Add link tracking
            $trackedBody = $this->wrapLinksWithTracking($personalizedBody, $trackingToken);
            
            // Add tracking pixel
            $finalBody = $this->addTrackingPixel($trackedBody, $trackingToken);

            // Send email (mocked for MVP)
            $result = $this->sendEmail(
                $account,
                $recipient['recipient_email'],
                $campaign['subject'],
                $finalBody,
                $recipient['recipient_name']
            );

            if ($result['success']) {
                // Update recipient status
                $this->updateRecipientStatus(
                    $recipient['id'], 
                    'sent', 
                    $account['id']
                );
                
                // Increment account sent count
                $this->outlookAccount->incrementSentCount($account['id']);
                $sent_count++;
            } else {
                // Mark as failed
                $this->updateRecipientStatus(
                    $recipient['id'], 
                    'failed', 
                    $account['id'],
                    $result['error']
                );
                $failed_count++;
            }

            // Small delay to simulate real sending (remove in production)
            usleep(100000); // 0.1 second
        }

        // Update campaign status
        if ($sent_count > 0) {
            $this->updateCampaignStatus($campaign_id, 'completed');
        }

        return [
            'success' => true,
            'sent' => $sent_count,
            'failed' => $failed_count,
            'message' => "Campaign processed: {$sent_count} sent, {$failed_count} failed"
        ];
    }

    private function sendEmail($account, $to, $subject, $body, $recipient_name) {
        // In production, use PHPMailer or similar library with Outlook SMTP
        // This is a mocked implementation for MVP
        
        // Simulate success rate (95% success)
        $success = (rand(1, 100) <= 95);

        if ($success) {
            // Mock successful send
            return [
                'success' => true,
                'message' => "Email sent from {$account['email']} to {$to}"
            ];
        } else {
            // Mock failure
            return [
                'success' => false,
                'error' => 'Simulated send failure'
            ];
        }

        /* Production implementation would look like:
        require 'PHPMailer/PHPMailer.php';
        require 'PHPMailer/SMTP.php';
        
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp-mail.outlook.com';
            $mail->SMTPAuth = true;
            $mail->Username = $account['email'];
            $mail->Password = base64_decode($account['password']);
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            $mail->setFrom($account['email']);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = str_replace('{{name}}', $recipient_name, $body);
            
            $mail->send();
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        */
    }

    private function updateRecipientStatus($recipient_id, $status, $account_id, $error = null) {
        $query = "UPDATE campaign_recipients 
                  SET status = :status, 
                      outlook_account_id = :account_id, 
                      sent_at = NOW(),
                      error_message = :error
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":account_id", $account_id);
        $stmt->bindParam(":error", $error);
        $stmt->bindParam(":id", $recipient_id);
        
        return $stmt->execute();
    }
    
    private function updateRecipientTrackingToken($recipient_id, $trackingToken) {
        $query = "UPDATE campaign_recipients 
                  SET tracking_token = :tracking_token
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":tracking_token", $trackingToken);
        $stmt->bindParam(":id", $recipient_id);
        
        return $stmt->execute();
    }

    private function updateCampaignStatus($campaign_id, $status) {
        $query = "UPDATE campaigns SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $campaign_id);
        
        return $stmt->execute();
    }
}
