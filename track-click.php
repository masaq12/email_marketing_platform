<?php
/**
 * Link Click Tracking Endpoint
 * This file tracks when a link in an email is clicked and redirects to the original URL
 */

require_once 'config/database.php';

// Get parameters
$token = $_GET['t'] ?? '';
$url = $_GET['url'] ?? '';

// Redirect to homepage if missing parameters
if (empty($token) || empty($url)) {
    header('Location: /');
    exit;
}

// Decode the URL
$targetUrl = base64_decode($url);

// Validate URL
if (!filter_var($targetUrl, FILTER_VALIDATE_URL)) {
    header('Location: /');
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get recipient info from tracking token
    $query = "SELECT cr.id, cr.campaign_id, cr.lead_id, cr.click_count 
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
        $currentClickCount = $recipient['click_count'];
        $isFirstClick = ($currentClickCount == 0);
        
        // Get client info
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Insert click event into email_link_clicks table
        $insertQuery = "INSERT INTO email_link_clicks (campaign_id, recipient_id, link_url, clicked_at, ip_address, user_agent)
                       VALUES (:campaign_id, :recipient_id, :link_url, NOW(), :ip_address, :user_agent)";
        
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(':campaign_id', $campaignId);
        $insertStmt->bindParam(':recipient_id', $recipientId);
        $insertStmt->bindParam(':link_url', $targetUrl);
        $insertStmt->bindParam(':ip_address', $ipAddress);
        $insertStmt->bindParam(':user_agent', $userAgent);
        $insertStmt->execute();
        
        // Update campaign_recipients with click info
        $updateQuery = "UPDATE campaign_recipients 
                       SET click_count = click_count + 1,
                           first_clicked_at = COALESCE(first_clicked_at, NOW()),
                           last_clicked_at = NOW()
                       WHERE id = :recipient_id";
        
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':recipient_id', $recipientId);
        $updateStmt->execute();
        
        // Update campaign analytics
        $campaignUpdateQuery = "UPDATE campaigns 
                               SET click_count = (SELECT COUNT(*) FROM email_link_clicks WHERE campaign_id = :campaign_id),
                                   unique_clicks = (SELECT COUNT(DISTINCT recipient_id) FROM email_link_clicks WHERE campaign_id = :campaign_id),
                                   click_rate = CASE 
                                       WHEN sent_count > 0 THEN 
                                           ROUND((SELECT COUNT(DISTINCT recipient_id) FROM email_link_clicks WHERE campaign_id = :campaign_id) * 100.0 / sent_count, 2)
                                       ELSE 0 
                                   END
                               WHERE id = :campaign_id";
        
        $campaignStmt = $db->prepare($campaignUpdateQuery);
        $campaignStmt->bindParam(':campaign_id', $campaignId);
        $campaignStmt->execute();
        
        // Log to email_analytics table
        $analyticsQuery = "INSERT INTO email_analytics (campaign_id, recipient_id, event_type, event_data)
                          VALUES (:campaign_id, :recipient_id, 'clicked', :event_data)";
        
        $analyticsStmt = $db->prepare($analyticsQuery);
        $eventData = json_encode([
            'url' => $targetUrl,
            'ip' => $ipAddress,
            'user_agent' => $userAgent,
            'is_first_click' => $isFirstClick,
            'click_number' => $currentClickCount + 1
        ]);
        
        $analyticsStmt->bindParam(':campaign_id', $campaignId);
        $analyticsStmt->bindParam(':recipient_id', $recipientId);
        $analyticsStmt->bindParam(':event_data', $eventData);
        $analyticsStmt->execute();
    }
    
} catch (Exception $e) {
    // Log error but still redirect
    error_log("Link tracking error: " . $e->getMessage());
}

// Redirect to the target URL
header('Location: ' . $targetUrl);
exit;
