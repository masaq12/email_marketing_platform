<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Campaign.php';
require_once 'classes/Lead.php';
require_once 'classes/EmailSender.php';
require_once 'includes/pagination.php';

$database = new Database();
$db = $database->getConnection();
$campaign = new Campaign($db);
$lead = new Lead($db);

$action = $_GET['action'] ?? 'list';
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_campaign'])) {
        $campaign->name = $_POST['name'];
        $campaign->subject = $_POST['subject'];
        $campaign->body = $_POST['body'];
        $campaign->status = 'draft';
        
        $campaign_id = $campaign->create();
        if ($campaign_id) {
            // Add recipients
            if (!empty($_POST['recipients'])) {
                $campaign->addRecipients($campaign_id, $_POST['recipients']);
            }
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Campaign created successfully!'];
            header('Location: campaigns.php?action=view&id=' . $campaign_id);
            exit;
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to create campaign.'];
        }
    }
    
    if (isset($_POST['send_campaign'])) {
        $emailSender = new EmailSender($db);
        $result = $emailSender->sendCampaign($_POST['campaign_id']);
        
        if ($result['success']) {
            $_SESSION['message'] = ['type' => 'success', 'text' => $result['message']];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => $result['message']];
        }
        header('Location: campaigns.php?action=view&id=' . $_POST['campaign_id']);
        exit;
    }
    
    if (isset($_POST['delete_campaign'])) {
        if ($campaign->delete($_POST['id'])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Campaign deleted successfully!'];
        }
        header('Location: campaigns.php');
        exit;
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Get filtered campaigns
if (!empty($search) || !empty($filterStatus)) {
    $campaigns = $campaign->getFiltered($search, $filterStatus, $perPage, $offset);
    $totalCampaigns = $campaign->countFiltered($search, $filterStatus);
} else {
    $campaigns = $campaign->getFiltered('', '', $perPage, $offset);
    $totalCampaigns = $campaign->countFiltered('', '');
}

$totalPages = ceil($totalCampaigns / $perPage);

$allLeads = $lead->getAllEmail(1000, 0);

// Get single campaign for view
$viewCampaign = null;
$recipients = [];
if ($action === 'view' && isset($_GET['id'])) {
    $viewCampaign = $campaign->getById($_GET['id']);
    $recipients = $campaign->getRecipients($_GET['id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaigns - Email Marketing Platform</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message['type']; ?>">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>
        
        <div class="page-header">
            <h1>Email Campaigns</h1>
            <div class="page-actions">
                <?php if ($action !== 'create' && $action !== 'view'): ?>
                    <a href="export-campaigns.php" class="btn btn-secondary" style="background: #48bb78;">
                        📥 Export to CSV
                    </a>
                    <a href="campaigns.php?action=create" class="btn btn-primary">Create Campaign</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($action === 'create'): ?>
            <div class="form-container">
                <h2>Create New Campaign</h2>
                <form method="POST" action="campaigns.php">
                    <div class="form-group">
                        <label for="name">Campaign Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Email Subject *</label>
                        <input type="text" id="subject" name="subject" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="body">Email Body *</label>
                        <textarea id="body" name="body" rows="10" required 
                                  placeholder="You can use {{name}} to personalize with recipient's name"></textarea>
                        <small>Use {{name}} to insert recipient's name</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Select Recipients *</label>
                        <div class="checkbox-group">
                            <?php if (empty($allLeads)): ?>
                                <p>No leads available. <a href="leads.php?action=create">Add leads first</a>.</p>
                            <?php else: ?>
                                <?php foreach ($allLeads as $leadItem): ?>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="recipients[]" value="<?php echo $leadItem['id']; ?>">
                                        <span><?php echo htmlspecialchars($leadItem['name']); ?> 
                                              (<?php echo htmlspecialchars($leadItem['email']); ?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="create_campaign" class="btn btn-primary">Create Campaign</button>
                        <a href="campaigns.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
        <?php elseif ($action === 'view' && $viewCampaign): ?>
            <div class="campaign-details">
                <div class="campaign-header">
                    <div>
                        <h2><?php echo htmlspecialchars($viewCampaign['name']); ?></h2>
                        <span class="status-badge status-<?php echo $viewCampaign['status']; ?>">
                            <?php echo ucfirst($viewCampaign['status']); ?>
                        </span>
                    </div>
                    <div class="campaign-actions">
                        <?php if ($viewCampaign['status'] === 'draft'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="campaign_id" value="<?php echo $viewCampaign['id']; ?>">
                                <button type="submit" name="send_campaign" class="btn btn-primary"
                                        onclick="return confirm('Are you sure you want to send this campaign?');">
                                    Send Campaign
                                </button>
                            </form>
                        <?php endif; ?>
                        <a href="campaigns.php" class="btn btn-secondary">Back to List</a>
                    </div>
                </div>
                
                <div class="campaign-stats">
                    <div class="stat-item">
                        <span class="stat-label">Total Recipients:</span>
                        <span class="stat-value"><?php echo number_format($viewCampaign['total_recipients'] ?? 0); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Sent:</span>
                        <span class="stat-value"><?php echo number_format($viewCampaign['sent_count'] ?? 0); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Created:</span>
                        <span class="stat-value"><?php echo date('M d, Y H:i', strtotime($viewCampaign['created_at'])); ?></span>
                    </div>
                </div>
                
                <?php if ($viewCampaign['status'] === 'completed' && $viewCampaign['sent_count'] > 0): ?>
                    <div style="margin-top: 20px;">
                        <a href="analytics.php?id=<?php echo $viewCampaign['id']; ?>" class="btn btn-primary" style="background: #48bb78;">
                            📊 View Analytics & Tracking
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="campaign-content">
                    <h3>Email Content</h3>
                    <div class="email-preview">
                        <div class="email-subject">
                            <strong>Subject:</strong> <?php echo htmlspecialchars($viewCampaign['subject']); ?>
                        </div>
                        <div class="email-body">
                            <?php echo nl2br(htmlspecialchars($viewCampaign['body'])); ?>
                        </div>
                    </div>
                </div>
                
                <div class="campaign-recipients">
                    <h3>Recipients</h3>
                    <?php if (empty($recipients)): ?>
                        <p>No recipients added to this campaign.</p>
                    <?php else: ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Company</th>
                                    <th>Status</th>
                                    <th>Sent From</th>
                                    <th>Sent At</th>
                                    <th>Opens</th>
                                    <th>Clicks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recipients as $recipient): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($recipient['name']); ?></td>
                                        <td><?php echo htmlspecialchars($recipient['email']); ?></td>
                                        <td><?php echo htmlspecialchars($recipient['company'] ?? '-'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $recipient['status']; ?>">
                                                <?php echo ucfirst($recipient['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($recipient['sender_email'] ?? '-'); ?></td>
                                        <td><?php echo $recipient['sent_at'] ? date('M d, Y H:i', strtotime($recipient['sent_at'])) : '-'; ?></td>
                                        <td>
                                            <?php if (isset($recipient['open_count']) && $recipient['open_count'] > 0): ?>
                                                <span class="badge badge-success"><?php echo $recipient['open_count']; ?></span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (isset($recipient['click_count']) && $recipient['click_count'] > 0): ?>
                                                <span class="badge badge-info"><?php echo $recipient['click_count']; ?></span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Search and Filter Section -->
            <div class="search-filter-section">
                <form method="GET" action="campaigns.php" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="Search by campaign name or subject..." 
                               value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                    
                    <div class="filter-group">
                        <select name="status" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="draft" <?php echo $filterStatus === 'draft' ? 'selected' : ''; ?>>Draft</option>
                            <option value="sending" <?php echo $filterStatus === 'sending' ? 'selected' : ''; ?>>Sending</option>
                            <option value="completed" <?php echo $filterStatus === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                        
                        <?php if (!empty($search) || !empty($filterStatus)): ?>
                            <a href="campaigns.php" class="btn btn-secondary">Clear Filters</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="table-container">
                <div class="table-header">
                    <p>Total Campaigns: <?php echo number_format($totalCampaigns); ?></p>
                </div>
                
                <?php if (empty($campaigns)): ?>
                    <div class="empty-state">
                        <?php if (!empty($search) || !empty($filterStatus)): ?>
                            <p>No campaigns found matching your filters. <a href="campaigns.php">Clear filters</a></p>
                        <?php else: ?>
                            <p>No campaigns yet. <a href="campaigns.php?action=create">Create your first campaign</a></p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Campaign Name</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Recipients</th>
                                <th>Sent</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($campaigns as $campaignItem): ?>
                                <tr>
                                    <td>
                                        <a href="campaigns.php?action=view&id=<?php echo $campaignItem['id']; ?>">
                                            <?php echo htmlspecialchars($campaignItem['name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($campaignItem['subject'], 0, 50)); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $campaignItem['status']; ?>">
                                            <?php echo ucfirst($campaignItem['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($campaignItem['total_recipients'] ?? 0); ?></td>
                                    <td><?php echo number_format($campaignItem['sent_count'] ?? 0); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($campaignItem['created_at'])); ?></td>
                                    <td class="actions">
                                        <a href="campaigns.php?action=view&id=<?php echo $campaignItem['id']; ?>" 
                                           class="btn btn-sm btn-primary">View</a>
                                        <a href="analytics.php?id=<?php echo $campaignItem['id']; ?>" 
                                           class="btn btn-sm btn-secondary">Analytics</a>
                                        <form method="POST" style="display:inline;" 
                                              onsubmit="return confirm('Are you sure?');">
                                            <input type="hidden" name="id" value="<?php echo $campaignItem['id']; ?>">
                                            <button type="submit" name="delete_campaign" 
                                                    class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php 
                    echo renderPagination($page, $totalPages, [
                        'search' => $search,
                        'status' => $filterStatus
                    ]);
                    ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
