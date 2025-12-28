<?php
/**
 * Email Analytics Class
 * Handles all analytics and reporting functionality
 */

class EmailAnalytics {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Get comprehensive analytics for a campaign
     */
    public function getCampaignAnalytics($campaignId) {
        $query = "SELECT 
                    c.*,
                    COUNT(DISTINCT cr.id) as total_recipients,
                    SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) as sent_count,
                    SUM(CASE WHEN cr.open_count > 0 THEN 1 ELSE 0 END) as unique_opens,
                    SUM(cr.open_count) as total_opens,
                    SUM(CASE WHEN cr.click_count > 0 THEN 1 ELSE 0 END) as unique_clicks,
                    SUM(cr.click_count) as total_clicks,
                    CASE WHEN SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) > 0 
                        THEN ROUND(SUM(CASE WHEN cr.open_count > 0 THEN 1 ELSE 0 END) * 100.0 / SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END), 2)
                        ELSE 0 
                    END as open_rate,
                    CASE WHEN SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) > 0 
                        THEN ROUND(SUM(CASE WHEN cr.click_count > 0 THEN 1 ELSE 0 END) * 100.0 / SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END), 2)
                        ELSE 0 
                    END as click_rate
                  FROM campaigns c
                  LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
                  WHERE c.id = :campaign_id
                  GROUP BY c.id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get list of recipients who opened the email
     */
    public function getOpenedRecipients($campaignId) {
        $query = "SELECT 
                    l.id,
                    l.name,
                    l.email,
                    l.company,
                    cr.open_count,
                    cr.first_opened_at,
                    cr.last_opened_at
                  FROM campaign_recipients cr
                  JOIN leads l ON cr.lead_id = l.id
                  WHERE cr.campaign_id = :campaign_id 
                    AND cr.open_count > 0
                  ORDER BY cr.first_opened_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get list of recipients who clicked links
     */
    public function getClickedRecipients($campaignId) {
        $query = "SELECT 
                    l.id,
                    l.name,
                    l.email,
                    l.company,
                    cr.click_count,
                    cr.first_clicked_at,
                    cr.last_clicked_at
                  FROM campaign_recipients cr
                  JOIN leads l ON cr.lead_id = l.id
                  WHERE cr.campaign_id = :campaign_id 
                    AND cr.click_count > 0
                  ORDER BY cr.first_clicked_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get detailed open history for a campaign
     */
    public function getOpenHistory($campaignId) {
        $query = "SELECT 
                    eo.*,
                    l.name as recipient_name,
                    l.email as recipient_email
                  FROM email_opens eo
                  JOIN campaign_recipients cr ON eo.recipient_id = cr.id
                  JOIN leads l ON cr.lead_id = l.id
                  WHERE eo.campaign_id = :campaign_id
                  ORDER BY eo.opened_at DESC
                  LIMIT 100";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get detailed click history for a campaign
     */
    public function getClickHistory($campaignId) {
        $query = "SELECT 
                    elc.*,
                    l.name as recipient_name,
                    l.email as recipient_email
                  FROM email_link_clicks elc
                  JOIN campaign_recipients cr ON elc.recipient_id = cr.id
                  JOIN leads l ON cr.lead_id = l.id
                  WHERE elc.campaign_id = :campaign_id
                  ORDER BY elc.clicked_at DESC
                  LIMIT 100";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get engagement timeline (opens and clicks over time)
     */
    public function getEngagementTimeline($campaignId) {
        $query = "SELECT 
                    DATE(event_time) as date,
                    SUM(opens) as opens,
                    SUM(clicks) as clicks
                  FROM (
                    SELECT opened_at as event_time, 1 as opens, 0 as clicks
                    FROM email_opens WHERE campaign_id = :campaign_id
                    UNION ALL
                    SELECT clicked_at as event_time, 0 as opens, 1 as clicks
                    FROM email_link_clicks WHERE campaign_id = :campaign_id
                  ) events
                  GROUP BY DATE(event_time)
                  ORDER BY date";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get top clicked links
     */
    public function getTopClickedLinks($campaignId, $limit = 10) {
        $query = "SELECT 
                    link_url,
                    COUNT(*) as click_count,
                    COUNT(DISTINCT recipient_id) as unique_clicks
                  FROM email_link_clicks
                  WHERE campaign_id = :campaign_id
                  GROUP BY link_url
                  ORDER BY click_count DESC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':campaign_id', $campaignId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Export opened recipients to CSV
     */
    public function exportOpenedRecipientsCsv($campaignId) {
        $recipients = $this->getOpenedRecipients($campaignId);
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="opened_recipients_campaign_' . $campaignId . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        fputcsv($output, ['Name', 'Email', 'Company', 'Open Count', 'First Opened', 'Last Opened']);
        
        // Write data
        foreach ($recipients as $recipient) {
            fputcsv($output, [
                $recipient['name'],
                $recipient['email'],
                $recipient['company'] ?? '',
                $recipient['open_count'],
                $recipient['first_opened_at'],
                $recipient['last_opened_at']
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Export clicked recipients to CSV
     */
    public function exportClickedRecipientsCsv($campaignId) {
        $recipients = $this->getClickedRecipients($campaignId);
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="clicked_recipients_campaign_' . $campaignId . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Write headers
        fputcsv($output, ['Name', 'Email', 'Company', 'Click Count', 'First Clicked', 'Last Clicked']);
        
        // Write data
        foreach ($recipients as $recipient) {
            fputcsv($output, [
                $recipient['name'],
                $recipient['email'],
                $recipient['company'] ?? '',
                $recipient['click_count'],
                $recipient['first_clicked_at'],
                $recipient['last_clicked_at']
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Get overall analytics summary
     */
    public function getOverallAnalytics() {
        $query = "SELECT 
                    COUNT(DISTINCT c.id) as total_campaigns,
                    SUM(c.sent_count) as total_sent,
                    SUM(c.unique_opens) as total_unique_opens,
                    SUM(c.open_count) as total_opens,
                    SUM(c.unique_clicks) as total_unique_clicks,
                    SUM(c.click_count) as total_clicks,
                    CASE WHEN SUM(c.sent_count) > 0 
                        THEN ROUND(SUM(c.unique_opens) * 100.0 / SUM(c.sent_count), 2)
                        ELSE 0 
                    END as avg_open_rate,
                    CASE WHEN SUM(c.sent_count) > 0 
                        THEN ROUND(SUM(c.unique_clicks) * 100.0 / SUM(c.sent_count), 2)
                        ELSE 0 
                    END as avg_click_rate
                  FROM campaigns c
                  WHERE c.status IN ('completed', 'sending')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
