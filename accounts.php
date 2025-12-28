<?php
session_start();
require_once 'config/database.php';
require_once 'classes/OutlookAccount.php';
require_once 'includes/pagination.php';

$database = new Database();
$db = $database->getConnection();
$outlookAccount = new OutlookAccount($db);

$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_account'])) {
        $result = $outlookAccount->create(
            $_POST['email'],
            $_POST['password'],
            $_POST['daily_limit']
        );
        
        if ($result) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Account added successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to add account.'];
        }
        header('Location: accounts.php');
        exit;
    }
    
    if (isset($_POST['toggle_active'])) {
        if ($outlookAccount->toggleActive($_POST['id'])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Account status updated!'];
        }
        header('Location: accounts.php');
        exit;
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Get filtered accounts
$accounts = $outlookAccount->getFiltered($search, $filterStatus, $perPage, $offset);
$totalAccounts = $outlookAccount->countFiltered($search, $filterStatus);
$totalPages = ceil($totalAccounts / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outlook Accounts - Email Marketing Platform</title>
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
            <h1>Outlook Accounts</h1>
            <p class="subtitle">Manage your Outlook accounts for sending campaigns. The system automatically rotates between accounts to stay within daily limits.</p>
        </div>
        
        <div class="form-container">
            <h2>Add New Account</h2>
            <form method="POST" action="accounts.php">
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Outlook Email *</label>
                        <input type="email" id="email" name="email" required 
                               placeholder="sender@outlook.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="daily_limit">Daily Limit</label>
                        <input type="number" id="daily_limit" name="daily_limit" 
                               value="300" min="1" max="500">
                        <small>Recommended: 300 emails per day</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_account" class="btn btn-primary">Add Account</button>
                </div>
            </form>
        </div>
        
        <!-- Search and Filter Section -->
        <div class="search-filter-section">
            <form method="GET" action="accounts.php" class="search-form">
                <div class="search-input-group">
                    <input type="text" name="search" placeholder="Search by email..." 
                           value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>
                
                <div class="filter-group">
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filterStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    
                    <?php if (!empty($search) || !empty($filterStatus)): ?>
                        <a href="accounts.php" class="btn btn-secondary">Clear Filters</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <div class="table-container">
            <h2>Active Accounts (<?php echo number_format($totalAccounts); ?>)</h2>
            <?php if (empty($accounts)): ?>
                <div class="empty-state">
                    <?php if (!empty($search) || !empty($filterStatus)): ?>
                        <p>No accounts found matching your filters. <a href="accounts.php">Clear filters</a></p>
                    <?php else: ?>
                        <p>No accounts configured yet. Add your first Outlook account above.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Daily Limit</th>
                            <th>Sent Today</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Last Reset</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <?php 
                            $percentage = $account['daily_limit'] > 0 
                                ? min(100, ($account['sent_today'] / $account['daily_limit']) * 100) 
                                : 0;
                            $progressClass = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($account['email']); ?></td>
                                <td><?php echo number_format($account['daily_limit']); ?></td>
                                <td><?php echo number_format($account['sent_today']); ?></td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill progress-<?php echo $progressClass; ?>" 
                                             style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <small><?php echo number_format($percentage, 1); ?>%</small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $account['is_active'] ? 'completed' : 'draft'; ?>">
                                        <?php echo $account['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo $account['last_reset_date'] ? date('M d, Y', strtotime($account['last_reset_date'])) : 'Never'; ?></td>
                                <td class="actions">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="id" value="<?php echo $account['id']; ?>">
                                        <button type="submit" name="toggle_active" 
                                                class="btn btn-sm btn-secondary">
                                            <?php echo $account['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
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
                
                <div class="info-box">
                    <h3>💡 How Account Rotation Works</h3>
                    <ul>
                        <li>The system automatically selects the account with the lowest sent count</li>
                        <li>Each account can send up to its daily limit before rotating to the next</li>
                        <li>Counters reset automatically at midnight</li>
                        <li>Inactive accounts are skipped during rotation</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
