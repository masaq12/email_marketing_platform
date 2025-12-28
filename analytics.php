<?php
session_start();
require_once 'config/database.php';
require_once 'classes/EmailAnalytics.php';

$database = new Database();
$db = $database->getConnection();
$analytics = new EmailAnalytics($db);

$campaignId = $_GET['id'] ?? null;

if (!$campaignId) {
    header('Location: campaigns.php');
    exit;
}

// Handle export requests
if (isset($_GET['export'])) {
    if ($_GET['export'] === 'opened') {
        $analytics->exportOpenedRecipientsCsv($campaignId);
    } elseif ($_GET['export'] === 'clicked') {
        $analytics->exportClickedRecipientsCsv($campaignId);
    }
}

// Get analytics data
$campaignAnalytics = $analytics->getCampaignAnalytics($campaignId);
$openedRecipients = $analytics->getOpenedRecipients($campaignId);
$clickedRecipients = $analytics->getClickedRecipients($campaignId);
$openHistory = $analytics->getOpenHistory($campaignId);
$clickHistory = $analytics->getClickHistory($campaignId);
$topLinks = $analytics->getTopClickedLinks($campaignId, 10);
$timeline = $analytics->getEngagementTimeline($campaignId);

if (!$campaignAnalytics) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Campaign not found'];
    header('Location: campaigns.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign Analytics - <?php echo htmlspecialchars($campaignAnalytics['name']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .analytics-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .analytics-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .analytics-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #718096;
            margin: 0 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2d3748;
            margin: 0;
        }
        
        .stat-card .stat-label {
            font-size: 12px;
            color: #a0aec0;
            margin-top: 5px;
        }
        
        .stat-card.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card.primary h3,
        .stat-card.primary .stat-value,
        .stat-card.primary .stat-label {
            color: white;
        }
        
        .analytics-section {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .analytics-section h2 {
            margin: 0 0 20px 0;
            font-size: 20px;
            color: #2d3748;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .recipient-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .recipient-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .recipient-item:last-child {
            border-bottom: none;
        }
        
        .recipient-item:hover {
            background: #f7fafc;
        }
        
        .recipient-info {
            flex: 1;
        }
        
        .recipient-name {
            font-weight: 600;
            color: #2d3748;
        }
        
        .recipient-email {
            font-size: 14px;
            color: #718096;
        }
        
        .recipient-stats {
            text-align: right;
            font-size: 14px;
            color: #718096;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }
        
        .badge-success {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge-info {
            background: #bee3f8;
            color: #2c5282;
        }
        
        .timeline-item {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }
        
        .timeline-item:last-child {
            border-bottom: none;
        }
        
        .link-item {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .link-url {
            color: #4299e1;
            text-decoration: none;
            word-break: break-all;
            flex: 1;
            margin-right: 15px;
        }
        
        .link-stats {
            white-space: nowrap;
            font-size: 14px;
            color: #718096;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
        }
        
        .tab-container {
            margin-bottom: 20px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e2e8f0;
            gap: 10px;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: none;
            background: none;
            color: #718096;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="analytics-container">
        <div class="analytics-header">
            <div>
                <h1><?php echo htmlspecialchars($campaignAnalytics['name']); ?> - Analytics</h1>
                <p style="color: #718096; margin: 5px 0 0 0;">
                    Created: <?php echo date('M d, Y H:i', strtotime($campaignAnalytics['created_at'])); ?>
                </p>
            </div>
            <div>
                <a href="campaigns.php?action=view&id=<?php echo $campaignId; ?>" class="btn btn-secondary">
                    Back to Campaign
                </a>
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="analytics-stats">
            <div class="stat-card">
                <h3>Total Sent</h3>
                <div class="stat-value"><?php echo number_format($campaignAnalytics['sent_count'] ?? 0); ?></div>
            </div>
            
            <div class="stat-card primary">
                <h3>Unique Opens</h3>
                <div class="stat-value"><?php echo number_format($campaignAnalytics['unique_opens'] ?? 0); ?></div>
                <div class="stat-label">
                    <?php echo number_format($campaignAnalytics['open_rate'] ?? 0, 2); ?>% open rate
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Total Opens</h3>
                <div class="stat-value"><?php echo number_format($campaignAnalytics['total_opens'] ?? 0); ?></div>
                <div class="stat-label">
                    <?php 
                    $avgOpens = $campaignAnalytics['unique_opens'] > 0 
                        ? round($campaignAnalytics['total_opens'] / $campaignAnalytics['unique_opens'], 1) 
                        : 0;
                    echo $avgOpens; 
                    ?> avg per recipient
                </div>
            </div>
            
            <div class="stat-card primary">
                <h3>Unique Clicks</h3>
                <div class="stat-value"><?php echo number_format($campaignAnalytics['unique_clicks'] ?? 0); ?></div>
                <div class="stat-label">
                    <?php echo number_format($campaignAnalytics['click_rate'] ?? 0, 2); ?>% click rate
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Total Clicks</h3>
                <div class="stat-value"><?php echo number_format($campaignAnalytics['total_clicks'] ?? 0); ?></div>
                <div class="stat-label">
                    <?php 
                    $avgClicks = $campaignAnalytics['unique_clicks'] > 0 
                        ? round($campaignAnalytics['total_clicks'] / $campaignAnalytics['unique_clicks'], 1) 
                        : 0;
                    echo $avgClicks; 
                    ?> avg per recipient
                </div>
            </div>
        </div>
        
        <!-- Recipients Who Opened -->
        <div class="analytics-section">
            <h2>
                Recipients Who Opened 
                <span class="badge badge-success"><?php echo count($openedRecipients); ?></span>
                <?php if (!empty($openedRecipients)): ?>
                    <a href="analytics.php?id=<?php echo $campaignId; ?>&export=opened" class="btn btn-sm btn-primary">
                        📥 Export CSV
                    </a>
                <?php endif; ?>
            </h2>
            
            <?php if (empty($openedRecipients)): ?>
                <div class="empty-state">
                    <p>No opens recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="recipient-list">
                    <?php foreach ($openedRecipients as $recipient): ?>
                        <div class="recipient-item">
                            <div class="recipient-info">
                                <div class="recipient-name"><?php echo htmlspecialchars($recipient['name']); ?></div>
                                <div class="recipient-email"><?php echo htmlspecialchars($recipient['email']); ?></div>
                                <?php if ($recipient['company']): ?>
                                    <div class="recipient-email"><?php echo htmlspecialchars($recipient['company']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="recipient-stats">
                                <div>
                                    <strong><?php echo $recipient['open_count']; ?></strong> 
                                    <?php echo $recipient['open_count'] == 1 ? 'open' : 'opens'; ?>
                                </div>
                                <div style="font-size: 12px; margin-top: 4px;">
                                    First: <?php echo date('M d, H:i', strtotime($recipient['first_opened_at'])); ?>
                                </div>
                                <?php if ($recipient['open_count'] > 1): ?>
                                    <div style="font-size: 12px;">
                                        Last: <?php echo date('M d, H:i', strtotime($recipient['last_opened_at'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Recipients Who Clicked -->
        <div class="analytics-section">
            <h2>
                Recipients Who Clicked Links
                <span class="badge badge-info"><?php echo count($clickedRecipients); ?></span>
                <?php if (!empty($clickedRecipients)): ?>
                    <a href="analytics.php?id=<?php echo $campaignId; ?>&export=clicked" class="btn btn-sm btn-primary">
                        📥 Export CSV
                    </a>
                <?php endif; ?>
            </h2>
            
            <?php if (empty($clickedRecipients)): ?>
                <div class="empty-state">
                    <p>No clicks recorded yet.</p>
                </div>
            <?php else: ?>
                <div class="recipient-list">
                    <?php foreach ($clickedRecipients as $recipient): ?>
                        <div class="recipient-item">
                            <div class="recipient-info">
                                <div class="recipient-name"><?php echo htmlspecialchars($recipient['name']); ?></div>
                                <div class="recipient-email"><?php echo htmlspecialchars($recipient['email']); ?></div>
                                <?php if ($recipient['company']): ?>
                                    <div class="recipient-email"><?php echo htmlspecialchars($recipient['company']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="recipient-stats">
                                <div>
                                    <strong><?php echo $recipient['click_count']; ?></strong> 
                                    <?php echo $recipient['click_count'] == 1 ? 'click' : 'clicks'; ?>
                                </div>
                                <div style="font-size: 12px; margin-top: 4px;">
                                    First: <?php echo date('M d, H:i', strtotime($recipient['first_clicked_at'])); ?>
                                </div>
                                <?php if ($recipient['click_count'] > 1): ?>
                                    <div style="font-size: 12px;">
                                        Last: <?php echo date('M d, H:i', strtotime($recipient['last_clicked_at'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Top Clicked Links -->
        <?php if (!empty($topLinks)): ?>
            <div class="analytics-section">
                <h2>Top Clicked Links</h2>
                <div>
                    <?php foreach ($topLinks as $link): ?>
                        <div class="link-item">
                            <a href="<?php echo htmlspecialchars($link['link_url']); ?>" 
                               target="_blank" class="link-url">
                                <?php echo htmlspecialchars($link['link_url']); ?>
                            </a>
                            <div class="link-stats">
                                <strong><?php echo $link['click_count']; ?></strong> clicks 
                                (<?php echo $link['unique_clicks']; ?> unique)
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Engagement History -->
        <div class="analytics-section">
            <div class="tab-container">
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('opens-tab')">Recent Opens</button>
                    <button class="tab" onclick="switchTab('clicks-tab')">Recent Clicks</button>
                </div>
            </div>
            
            <div id="opens-tab" class="tab-content active">
                <h3 style="margin: 0 0 15px 0; font-size: 16px;">Recent Opens</h3>
                <?php if (empty($openHistory)): ?>
                    <div class="empty-state">No opens recorded yet.</div>
                <?php else: ?>
                    <div class="recipient-list" style="max-height: 300px;">
                        <?php foreach ($openHistory as $open): ?>
                            <div class="timeline-item">
                                <strong><?php echo htmlspecialchars($open['recipient_name']); ?></strong>
                                (<?php echo htmlspecialchars($open['recipient_email']); ?>)
                                opened the email
                                <span style="color: #a0aec0;">
                                    - <?php echo date('M d, Y H:i:s', strtotime($open['opened_at'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div id="clicks-tab" class="tab-content">
                <h3 style="margin: 0 0 15px 0; font-size: 16px;">Recent Clicks</h3>
                <?php if (empty($clickHistory)): ?>
                    <div class="empty-state">No clicks recorded yet.</div>
                <?php else: ?>
                    <div class="recipient-list" style="max-height: 300px;">
                        <?php foreach ($clickHistory as $click): ?>
                            <div class="timeline-item">
                                <strong><?php echo htmlspecialchars($click['recipient_name']); ?></strong>
                                (<?php echo htmlspecialchars($click['recipient_email']); ?>)
                                clicked 
                                <a href="<?php echo htmlspecialchars($click['link_url']); ?>" 
                                   target="_blank" style="color: #4299e1;">
                                    <?php echo htmlspecialchars(substr($click['link_url'], 0, 50)) . (strlen($click['link_url']) > 50 ? '...' : ''); ?>
                                </a>
                                <span style="color: #a0aec0;">
                                    - <?php echo date('M d, Y H:i:s', strtotime($click['clicked_at'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function switchTab(tabId) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Deactivate all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabId).classList.add('active');
            
            // Activate clicked tab
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
