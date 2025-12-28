<?php
// Check if user is logged in, if not redirect to login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<header class="main-header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <a href="index.php">📧 Email Marketing</a>
            </div>
            <nav class="main-nav">
                <a href="index.php" class="nav-link">Dashboard</a>
                <a href="leads.php" class="nav-link">Leads</a>
                <a href="campaigns.php" class="nav-link">Campaigns</a>
                <a href="accounts.php" class="nav-link">Accounts</a>
                <a href="scraper.php" class="nav-link">Web Scraper</a>
                <div class="user-menu">
                    <span class="user-greeting">👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="nav-link logout-link">Logout</a>
                </div>
            </nav>
        </div>
    </div>
</header>

<style>
.user-menu {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-left: auto;
}

.user-greeting {
    color: white;
    font-weight: 500;
}

.logout-link {
    background: rgba(255, 255, 255, 0.2);
    padding: 0.5rem 1rem;
    border-radius: 6px;
}

.logout-link:hover {
    background: rgba(255, 255, 255, 0.3);
}

@media (max-width: 768px) {
    .user-menu {
        margin-left: 0;
        margin-top: 0.5rem;
    }
}
</style>
