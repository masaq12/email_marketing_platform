<?php
/**
 * Email Open Tracking Endpoint
 * This file tracks when an email is opened by rendering a 1x1 transparent pixel
 */

require_once 'config/database.php';

// Get tracking token from URL
$token = $_GET['t'] ?? '';

if (empty($token)) {
    // Return 1x1 transparent pixel even on error
    header('Content-Type: image/gif');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get recipient info from tracking token
    $query = "SELECT cr.id, cr.campaign_id, cr.lead_id, cr.open_count 
              FROM campaign_recipients cr
              WHERE cr.tracking_token = :token AND cr.status = 'sent'
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    
    $recipient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($recipient) {
        $recipientId = $recipient['id'];
        $campaignId = $recipient['campaign_id'];
        $currentOpenCount = $recipient['open_count'];
        $isFirstOpen = ($currentOpenCount == 0);
        
        // Get client info
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Insert open event into email_opens table
        $insertQuery = "INSERT INTO email_opens (campaign_id, recipient_id, opened_at, ip_address, user_agent)
                       VALUES (:campaign_id, :recipient_id, NOW(), :ip_address, :user_agent)";
        
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(':campaign_id', $campaignId);
        $insertStmt->bindParam(':recipient_id', $recipientId);
        $insertStmt->bindParam(':ip_address', $ipAddress);
        $insertStmt->bindParam(':user_agent', $userAgent);
        $insertStmt->execute();
        
        // Update campaign_recipients with open info
        $updateQuery = "UPDATE campaign_recipients 
                       SET open_count = open_count + 1,
                           first_opened_at = COALESCE(first_opened_at, NOW()),
                           last_opened_at = NOW()
                       WHERE id = :recipient_id";
        
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':recipient_id', $recipientId);
        $updateStmt->execute();
        
        // Update campaign analytics
        $campaignUpdateQuery = "UPDATE campaigns 
                               SET open_count = (SELECT COUNT(*) FROM email_opens WHERE campaign_id = :campaign_id),
                                   unique_opens = (SELECT COUNT(DISTINCT recipient_id) FROM email_opens WHERE campaign_id = :campaign_id),
                                   open_rate = CASE 
                                       WHEN sent_count > 0 THEN 
                                           ROUND((SELECT COUNT(DISTINCT recipient_id) FROM email_opens WHERE campaign_id = :campaign_id) * 100.0 / sent_count, 2)
                                       ELSE 0 
                                   END
                               WHERE id = :campaign_id";
        
        $campaignStmt = $db->prepare($campaignUpdateQuery);
        $campaignStmt->bindParam(':campaign_id', $campaignId);
        $campaignStmt->execute();
        
        // Log to email_analytics table
        $analyticsQuery = "INSERT INTO email_analytics (campaign_id, recipient_id, event_type, event_data)
                          VALUES (:campaign_id, :recipient_id, 'opened', :event_data)";
        
        $analyticsStmt = $db->prepare($analyticsQuery);
        $eventData = json_encode([
            'ip' => $ipAddress,
            'user_agent' => $userAgent,
            'is_first_open' => $isFirstOpen,
            'open_number' => $currentOpenCount + 1
        ]);
        
        $analyticsStmt->bindParam(':campaign_id', $campaignId);
        $analyticsStmt->bindParam(':recipient_id', $recipientId);
        $analyticsStmt->bindParam(':event_data', $eventData);
        $analyticsStmt->execute();
    }
    
} catch (Exception $e) {
    // Log error but still return pixel
    error_log("Email tracking error: " . $e->getMessage());
}

// Always return a 1x1 transparent GIF pixel
header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
exit;
