<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get counts for dashboard
$leadsCount = $db->query("SELECT COUNT(*) as count FROM leads")->fetch()['count'];
$campaignsCount = $db->query("SELECT COUNT(*) as count FROM campaigns")->fetch()['count'];
$sentCount = $db->query("SELECT COUNT(*) as count FROM campaign_recipients WHERE status = 'sent'")->fetch()['count'];
$accountsCount = $db->query("SELECT COUNT(*) as count FROM outlook_accounts WHERE is_active = 1")->fetch()['count'];

// Get email analytics for last 30 days
$analyticsQuery = "SELECT 
    DATE(sent_at) as date,
    COUNT(*) as total_sent,
    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
FROM campaign_recipients 
WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY DATE(sent_at)
ORDER BY date DESC
LIMIT 30";
$analytics = $db->query($analyticsQuery)->fetchAll();

// Get campaign history
$campaignHistoryQuery = "SELECT c.*, 
    COUNT(DISTINCT cr.id) as total_recipients,
    SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) as sent_count,
    SUM(CASE WHEN cr.status = 'failed' THEN 1 ELSE 0 END) as failed_count
FROM campaigns c
LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
GROUP BY c.id
ORDER BY c.created_at DESC
LIMIT 10";
$campaignHistory = $db->query($campaignHistoryQuery)->fetchAll();

// Calculate success rate
$totalSent = $db->query("SELECT COUNT(*) as count FROM campaign_recipients WHERE status = 'sent'")->fetch()['count'];
$totalFailed = $db->query("SELECT COUNT(*) as count FROM campaign_recipients WHERE status = 'failed'")->fetch()['count'];
$successRate = ($totalSent + $totalFailed) > 0 ? round(($totalSent / ($totalSent + $totalFailed)) * 100, 1) : 0;

// Get recent activity
$recentActivity = $db->query("SELECT 
    c.name as campaign_name,
    l.email as recipient_email,
    cr.status,
    cr.sent_at,
    oa.email as sender_email
FROM campaign_recipients cr
JOIN campaigns c ON cr.campaign_id = c.id
JOIN leads l ON cr.lead_id = l.id
LEFT JOIN outlook_accounts oa ON cr.outlook_account_id = oa.id
WHERE cr.sent_at IS NOT NULL
ORDER BY cr.sent_at DESC
LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Marketing Platform - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .analytics-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .analytics-card {
            padding: 1.5rem;
            background: #f7fafc;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .analytics-card h4 {
            color: #4a5568;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .analytics-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }
        
        .analytics-chart {
            margin-top: 1.5rem;
            overflow-x: auto;
        }
        
        .chart-bar {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
        }
        
        .chart-label {
            min-width: 100px;
            font-size: 0.875rem;
            color: #718096;
        }
        
        .chart-visual {
            flex: 1;
            height: 30px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }
        
        .chart-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.3s;
        }
        
        .chart-value {
            min-width: 50px;
            text-align: right;
            font-size: 0.875rem;
            color: #4a5568;
            font-weight: 600;
            margin-left: 0.5rem;
        }
        
        .activity-feed {
            margin-top: 1rem;
        }
        
        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        
        .activity-icon.sent {
            background: #c6f6d5;
        }
        
        .activity-icon.failed {
            background: #fed7d7;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-details strong {
            color: #2d3748;
        }
        
        .activity-details small {
            display: block;
            color: #718096;
            margin-top: 0.25rem;
        }
        
        .activity-time {
            color: #718096;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard">
            <div class="page-header">
                <div>
                    <h1>Dashboard</h1>
                    <p class="subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</p>
                </div>
                <div class="page-actions">
                    <a href="campaigns.php?action=create" class="btn btn-primary">📧 New Campaign</a>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo number_format($leadsCount); ?></div>
                        <div class="stat-label">Total Leads</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📧</div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo number_format($campaignsCount); ?></div>
                        <div class="stat-label">Campaigns</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">✉️</div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo number_format($sentCount); ?></div>
                        <div class="stat-label">Emails Sent</div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-details">
                        <div class="stat-value"><?php echo $successRate; ?>%</div>
                        <div class="stat-label">Success Rate</div>
                    </div>
                </div>
            </div>
            
            <!-- Email Analytics -->
            <div class="analytics-section">
                <h2>📊 Email Analytics (Last 30 Days)</h2>
                
                <div class="analytics-grid">
                    <div class="analytics-card">
                        <h4>Total Emails Sent</h4>
                        <div class="analytics-value"><?php echo number_format($totalSent); ?></div>
                    </div>
                    
                    <div class="analytics-card">
                        <h4>Failed Deliveries</h4>
                        <div class="analytics-value"><?php echo number_format($totalFailed); ?></div>
                    </div>
                    
                    <div class="analytics-card">
                        <h4>Active Accounts</h4>
                        <div class="analytics-value"><?php echo $accountsCount; ?></div>
                    </div>
                </div>
                
                <?php if (!empty($analytics)): ?>
                <div class="analytics-chart">
                    <h3 style="margin-bottom: 1rem; color: #2d3748;">Daily Email Activity</h3>
                    <?php 
                    $maxSent = max(array_column($analytics, 'total_sent'));
                    foreach (array_slice($analytics, 0, 7) as $day): 
                        $percentage = $maxSent > 0 ? ($day['total_sent'] / $maxSent) * 100 : 0;
                    ?>
                        <div class="chart-bar">
                            <div class="chart-label"><?php echo date('M d', strtotime($day['date'])); ?></div>
                            <div class="chart-visual">
                                <div class="chart-fill" style="width: <?php echo $percentage; ?>%;"></div>
                            </div>
                            <div class="chart-value"><?php echo number_format($day['total_sent']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Campaign History -->
            <div class="recent-section">
                <div class="section-header">
                    <h2>📋 Campaign History</h2>
                    <a href="campaigns.php" class="btn btn-primary">View All</a>
                </div>
                
                <?php if (empty($campaignHistory)): ?>
                    <div class="empty-state">
                        <p>No campaigns yet. <a href="campaigns.php?action=create">Create your first campaign</a></p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Campaign Name</th>
                                <th>Status</th>
                                <th>Recipients</th>
                                <th>Sent</th>
                                <th>Failed</th>
                                <th>Success Rate</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campaignHistory as $campaign): 
                                $campSuccessRate = ($campaign['sent_count'] + $campaign['failed_count']) > 0 
                                    ? round(($campaign['sent_count'] / ($campaign['sent_count'] + $campaign['failed_count'])) * 100, 1) 
                                    : 0;
                            ?>
                                <tr>
                                    <td>
                                        <a href="campaigns.php?action=view&id=<?php echo $campaign['id']; ?>">
                                            <?php echo htmlspecialchars($campaign['name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $campaign['status']; ?>">
                                            <?php echo ucfirst($campaign['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($campaign['total_recipients'] ?? 0); ?></td>
                                    <td><?php echo number_format($campaign['sent_count'] ?? 0); ?></td>
                                    <td><?php echo number_format($campaign['failed_count'] ?? 0); ?></td>
                                    <td><strong><?php echo $campSuccessRate; ?>%</strong></td>
                                    <td><?php echo date('M d, Y', strtotime($campaign['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <!-- Recent Activity -->
            <?php if (!empty($recentActivity)): ?>
            <div class="recent-section">
                <div class="section-header">
                    <h2>🕐 Recent Activity</h2>
                </div>
                
                <div class="activity-feed">
                    <?php foreach ($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $activity['status']; ?>">
                                <?php echo $activity['status'] === 'sent' ? '✓' : '✗'; ?>
                            </div>
                            <div class="activity-details">
                                <strong><?php echo htmlspecialchars($activity['campaign_name']); ?></strong>
                                <small>
                                    <?php echo $activity['status'] === 'sent' ? 'Sent to' : 'Failed to send to'; ?> 
                                    <?php echo htmlspecialchars($activity['recipient_email']); ?>
                                    <?php if ($activity['sender_email']): ?>
                                        from <?php echo htmlspecialchars($activity['sender_email']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="activity-time">
                                <?php echo date('M d, g:i A', strtotime($activity['sent_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
