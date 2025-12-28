<?php
session_start();
require_once 'config/database.php';
require_once 'classes/WebScraper.php';
require_once 'classes/Lead.php';
require_once 'classes/BulkWebsiteScraper.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$scraper = new WebScraper();
$lead = new Lead($db);

$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

$scrapeResult = null;
$bulkScrapeResult = null;
$action = $_GET['action'] ?? 'single';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['scrape_website'])) {
        $url = $_POST['url'];
        $scrapeResult = $scraper->scrapeWebsite($url);
    }
    
    // Handle bulk CSV import and scrape
    if (isset($_POST['scrape_bulk'])) {
        if (isset($_FILES['websites_csv']) && $_FILES['websites_csv']['error'] === UPLOAD_ERR_OK) {
            $bulkScraper = new BulkWebsiteScraper($db);
            
            // Process CSV to get websites
            $csvResult = $bulkScraper->processCSV($_FILES['websites_csv']['tmp_name']);
            
            if ($csvResult['success']) {
                // Scrape all websites
                $bulkScrapeResult = $bulkScraper->scrapeWebsites($csvResult['websites']);
                $_SESSION['bulk_scrape_result'] = $bulkScrapeResult;
                header('Location: scraper.php?action=bulk_results');
                exit;
            } else {
                $_SESSION['message'] = [
                    'type' => 'error',
                    'text' => $csvResult['message']
                ];
                header('Location: scraper.php?action=bulk');
                exit;
            }
        } else {
            $_SESSION['message'] = [
                'type' => 'error',
                'text' => 'Please select a valid CSV file.'
            ];
            header('Location: scraper.php?action=bulk');
            exit;
        }
    }
    
    // Handle saving bulk scraped leads - NEW VERSION with individual contact selection
    if (isset($_POST['save_bulk_leads'])) {
        if (!empty($_POST['contacts'])) {
            $savedCount = 0;
            $failedCount = 0;
            
            foreach ($_POST['contacts'] as $contactData) {
                $data = json_decode($contactData, true);
                
                // Create lead entry
                $lead->name = $data['name'] ?? 'Unknown';
                $lead->company = $data['company'] ?? '';
                $lead->website = $data['website'] ?? '';
                $lead->email = !empty($data['email']) ? $data['email'] : null;
                $lead->phone = !empty($data['phone']) ? $data['phone'] : null;
                
                $leadId = $lead->create();
                
                if ($leadId) {
                    $savedCount++;
                } else {
                    $failedCount++;
                }
            }
            
            $_SESSION['message'] = [
                'type' => 'success',
                'text' => "Saved {$savedCount} contacts. {$failedCount} duplicates/failed."
            ];
        } else {
            $_SESSION['message'] = [
                'type' => 'error',
                'text' => 'No contacts selected.'
            ];
        }
        
        unset($_SESSION['bulk_scrape_result']);
        header('Location: scraper.php');
        exit;
    }
    
    if (isset($_POST['save_leads'])) {
        $savedCount = 0;
        $failedCount = 0;
        
        if (!empty($_POST['leads'])) {
            foreach ($_POST['leads'] as $leadData) {
                $data = json_decode($leadData, true);
                
                // Create lead entry
                $lead->name = $data['name'] ?? 'Unknown';
                $lead->company = $data['company'] ?? '';
                $lead->website = $data['website'] ?? '';
                $lead->email = !empty($data['email']) ? $data['email'] : null;
                $lead->phone = !empty($data['phone']) ? $data['phone'] : null;
                
                $leadId = $lead->create();
                
                if ($leadId) {
                    $savedCount++;
                } else {
                    $failedCount++;
                }
            }
        }
        
        $_SESSION['message'] = [
            'type' => 'success', 
            'text' => "Saved {$savedCount} leads. {$failedCount} duplicates/failed."
        ];
        header('Location: scraper.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Scraper - Email Marketing Platform</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .checkbox-controls {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 8px;
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .checkbox-controls button {
            padding: 0.5rem 1rem;
            border: none;
            background: #667eea;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
        }
        .checkbox-controls button:hover {
            background: #5568d3;
        }
        .checkbox-controls .uncheck-btn {
            background: #718096;
        }
        .checkbox-controls .uncheck-btn:hover {
            background: #4a5568;
        }
        .contact-section {
            margin-bottom: 2rem;
        }
        .contact-section h4 {
            color: #2d3748;
            margin-bottom: 1rem;
            font-size: 1.125rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .contact-type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #667eea;
            color: white;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .contact-type-badge.phone-badge {
            background: #48bb78;
        }
    </style>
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
            <h1>Web Scraper</h1>
            <p class="subtitle">Extract business contact information from websites</p>
        </div>
        
        <!-- Tab Navigation -->
        <div style="margin-bottom: 2rem; border-bottom: 2px solid #e2e8f0;">
            <div style="display: flex; gap: 1rem;">
                <a href="scraper.php?action=single" 
                   class="<?php echo ($action === 'single') ? 'tab-active' : 'tab-inactive'; ?>"
                   style="padding: 1rem 2rem; text-decoration: none; color: <?php echo ($action === 'single') ? '#667eea' : '#718096'; ?>; border-bottom: 3px solid <?php echo ($action === 'single') ? '#667eea' : 'transparent'; ?>; font-weight: 600; transition: all 0.3s;">
                    🔍 Single Website
                </a>
                <a href="scraper.php?action=bulk" 
                   class="<?php echo ($action === 'bulk' || $action === 'bulk_results') ? 'tab-active' : 'tab-inactive'; ?>"
                   style="padding: 1rem 2rem; text-decoration: none; color: <?php echo ($action === 'bulk' || $action === 'bulk_results') ? '#667eea' : '#718096'; ?>; border-bottom: 3px solid <?php echo ($action === 'bulk' || $action === 'bulk_results') ? '#667eea' : 'transparent'; ?>; font-weight: 600; transition: all 0.3s;">
                    📊 Bulk Website Import
                </a>
            </div>
        </div>
        
        <?php if ($action === 'bulk'): ?>
            <!-- Bulk Website Import Form -->
            <div class="form-container">
                <h2>Bulk Website Import & Scrape</h2>
                <div class="info-box">
                    <h3>📊 CSV Format Requirements</h3>
                    <p>Your CSV file should have a column named <strong>"website"</strong> or <strong>"url"</strong> containing website URLs.</p>
                    <p><strong>Example:</strong></p>
                    <pre style="background: #f5f5f5; padding: 10px; border-radius: 4px;">website
https://example.com
https://company1.com
https://business2.com</pre>
                    <div style="margin-top: 1rem;">
                        <a href="download-sample-websites-csv.php" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span>📥</span> Download Sample CSV File
                        </a>
                    </div>
                    <p style="margin-top: 1rem; color: #d97706; font-weight: 500;">
                        ⚠️ Note: Bulk scraping can take time. Limit: 1000 websites per upload.
                    </p>
                </div>
                
                <form method="POST" action="scraper.php?action=bulk" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="websites_csv">Select CSV File *</label>
                        <input type="file" id="websites_csv" name="websites_csv" accept=".csv" required>
                        <small>Maximum file size: 10MB. Maximum 1000 websites.</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="scrape_bulk" class="btn btn-primary">
                            🚀 Import & Scrape All Websites
                        </button>
                        <a href="scraper.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
        <?php elseif ($action === 'bulk_results' && isset($_SESSION['bulk_scrape_result'])): ?>
            <?php $bulkResult = $_SESSION['bulk_scrape_result']; ?>
            
            <div class="alert alert-success">
                ✓ Bulk scraping completed! Summary:
                <ul style="margin-top: 0.5rem; margin-bottom: 0;">
                    <li>Total Websites: <?php echo $bulkResult['summary']['total_websites']; ?></li>
                    <li>Successfully Scraped: <?php echo $bulkResult['summary']['successful']; ?></li>
                    <li>Failed: <?php echo $bulkResult['summary']['failed']; ?></li>
                    <li>Total Emails Found: <?php echo $bulkResult['summary']['total_emails']; ?></li>
                    <li>Total Phones Found: <?php echo $bulkResult['summary']['total_phones']; ?></li>
                </ul>
            </div>
            
            <form method="POST" action="scraper.php">
                <div class="extracted-data">
                    <h3>Select Contacts to Save</h3>
                    
                    <!-- Check/Uncheck All Controls -->
                    <div class="checkbox-controls">
                        <button type="button" onclick="checkAllBulk()" class="check-btn">✓ Check All</button>
                        <button type="button" onclick="uncheckAllBulk()" class="uncheck-btn">✗ Uncheck All</button>
                        <span id="selectedBulkCount" style="margin-left: auto; color: #4a5568; font-weight: 500;">
                            0 selected
                        </span>
                    </div>
                    
                    <?php 
                    $totalContactsShown = 0;
                    foreach ($bulkResult['results'] as $resultIndex => $result): 
                        if ($result['success'] && ($result['email_count'] > 0 || $result['phone_count'] > 0)): 
                    ?>
                        <div style="border: 2px solid #e2e8f0; border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem; background: white;">
                            <h4 style="margin: 0 0 0.5rem 0; color: #2d3748; font-size: 1.125rem;">
                                <?php echo htmlspecialchars($result['company']); ?>
                            </h4>
                            <p style="margin: 0 0 1rem 0; color: #718096; font-size: 0.875rem;">
                                <?php echo htmlspecialchars($result['url']); ?>
                            </p>
                            
                            <!-- Email Contacts Section -->
                            <?php if (!empty($result['emails'])): ?>
                                <div class="contact-section">
                                    <h4>
                                        <span class="contact-type-badge">📧 Email Contacts</span>
                                        <span style="font-size: 0.875rem; color: #718096; font-weight: normal;">
                                            (<?php echo count($result['emails']); ?> found)
                                        </span>
                                    </h4>
                                    <div class="contacts-grid">
                                        <?php foreach ($result['emails'] as $email): 
                                            $contactData = [
                                                'name' => 'Contact from ' . $result['company'],
                                                'company' => $result['company'],
                                                'website' => $result['url'],
                                                'email' => $email,
                                                'phone' => null
                                            ];
                                            $totalContactsShown++;
                                        ?>
                                            <label class="contact-card">
                                                <input type="checkbox" name="contacts[]" class="bulk-contact-checkbox"
                                                       value='<?php echo htmlspecialchars(json_encode($contactData)); ?>' 
                                                       checked
                                                       onchange="updateBulkCount()">
                                                <div class="contact-info">
                                                    <div class="contact-field">
                                                        <span class="field-icon">📧</span>
                                                        <span><strong><?php echo htmlspecialchars($email); ?></strong></span>
                                                    </div>
                                                    <div class="contact-field" style="font-size: 0.875rem; color: #718096;">
                                                        <span>Email Contact</span>
                                                    </div>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Phone Contacts Section -->
                            <?php if (!empty($result['phones'])): ?>
                                <div class="contact-section">
                                    <h4>
                                        <span class="contact-type-badge phone-badge">📞 Phone Contacts</span>
                                        <span style="font-size: 0.875rem; color: #718096; font-weight: normal;">
                                            (<?php echo count($result['phones']); ?> found)
                                        </span>
                                    </h4>
                                    <div class="contacts-grid">
                                        <?php foreach ($result['phones'] as $phone): 
                                            $contactData = [
                                                'name' => 'Contact from ' . $result['company'],
                                                'company' => $result['company'],
                                                'website' => $result['url'],
                                                'email' => null,
                                                'phone' => $phone
                                            ];
                                            $totalContactsShown++;
                                        ?>
                                            <label class="contact-card">
                                                <input type="checkbox" name="contacts[]" class="bulk-contact-checkbox"
                                                       value='<?php echo htmlspecialchars(json_encode($contactData)); ?>' 
                                                       checked
                                                       onchange="updateBulkCount()">
                                                <div class="contact-info">
                                                    <div class="contact-field">
                                                        <span class="field-icon">📞</span>
                                                        <span><strong><?php echo htmlspecialchars($phone); ?></strong></span>
                                                    </div>
                                                    <div class="contact-field" style="font-size: 0.875rem; color: #718096;">
                                                        <span>Phone Contact</span>
                                                    </div>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                    
                    <?php if ($totalContactsShown === 0): ?>
                        <div class="alert alert-warning">
                            No contacts found in scraped websites.
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($totalContactsShown > 0): ?>
                    <div class="form-actions">
                        <button type="submit" name="save_bulk_leads" class="btn btn-primary">
                            Save Selected Contacts to Leads
                        </button>
                        <a href="scraper.php" class="btn btn-secondary">Start Over</a>
                    </div>
                <?php endif; ?>
            </form>
            
        <?php else: ?>
            <!-- Single Website Scrape Form -->
            <div class="form-container">
                <h2>Scrape Website</h2>
                <form method="POST" action="scraper.php">
                    <div class="form-group">
                        <label for="url">Website URL *</label>
                        <input type="url" id="url" name="url" required 
                               placeholder="https://example.com"
                               value="<?php echo htmlspecialchars($_POST['url'] ?? ''); ?>">
                        <small>Enter a complete URL including https://</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="scrape_website" class="btn btn-primary">
                            🔍 Scrape Website
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if ($scrapeResult): ?>
            <div class="scrape-results">
                <?php if ($scrapeResult['success']): ?>
                    <div class="alert alert-success">
                        ✓ Successfully scraped: <?php echo htmlspecialchars($scrapeResult['url']); ?>
                    </div>
                    
                    <div class="results-summary">
                        <h3>Found Information</h3>
                        <div class="summary-grid">
                            <div class="summary-item">
                                <span class="summary-label">Company:</span>
                                <span class="summary-value"><?php echo htmlspecialchars($scrapeResult['company']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Emails Found:</span>
                                <span class="summary-value"><?php echo count($scrapeResult['emails']); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Phones Found:</span>
                                <span class="summary-value"><?php echo count($scrapeResult['phones']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($scrapeResult['emails']) || !empty($scrapeResult['phones'])): ?>
                        <form method="POST" action="scraper.php" id="saveLeadsForm">
                            <div class="extracted-data">
                                <h3>Select Contacts to Save</h3>
                                
                                <!-- Check/Uncheck All Controls -->
                                <div class="checkbox-controls">
                                    <button type="button" onclick="checkAll()" class="check-btn">✓ Check All</button>
                                    <button type="button" onclick="uncheckAll()" class="uncheck-btn">✗ Uncheck All</button>
                                    <span id="selectedCount" style="margin-left: auto; color: #4a5568; font-weight: 500;">
                                        0 selected
                                    </span>
                                </div>
                                
                                <!-- Email Contacts Section -->
                                <?php if (!empty($scrapeResult['emails'])): ?>
                                    <div class="contact-section">
                                        <h4>
                                            <span class="contact-type-badge">📧 Email Contacts</span>
                                            <span style="font-size: 0.875rem; color: #718096; font-weight: normal;">
                                                (<?php echo count($scrapeResult['emails']); ?> found)
                                            </span>
                                        </h4>
                                        <div class="contacts-grid">
                                            <?php foreach ($scrapeResult['emails'] as $email): 
                                                $leadData = [
                                                    'name' => 'Contact from ' . $scrapeResult['company'],
                                                    'company' => $scrapeResult['company'],
                                                    'website' => $scrapeResult['url'],
                                                    'email' => $email,
                                                    'phone' => null
                                                ];
                                            ?>
                                                <label class="contact-card">
                                                    <input type="checkbox" name="leads[]" class="lead-checkbox"
                                                           value='<?php echo htmlspecialchars(json_encode($leadData)); ?>' 
                                                           checked
                                                           onchange="updateSelectedCount()">
                                                    <div class="contact-info">
                                                        <div class="contact-field">
                                                            <span class="field-icon">📧</span>
                                                            <span><strong><?php echo htmlspecialchars($email); ?></strong></span>
                                                        </div>
                                                        <div class="contact-field" style="font-size: 0.875rem; color: #718096;">
                                                            <span>Email Contact</span>
                                                        </div>
                                                    </div>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Phone Contacts Section -->
                                <?php if (!empty($scrapeResult['phones'])): ?>
                                    <div class="contact-section">
                                        <h4>
                                            <span class="contact-type-badge phone-badge">📞 Phone Contacts</span>
                                            <span style="font-size: 0.875rem; color: #718096; font-weight: normal;">
                                                (<?php echo count($scrapeResult['phones']); ?> found)
                                            </span>
                                        </h4>
                                        <div class="contacts-grid">
                                            <?php foreach ($scrapeResult['phones'] as $phone): 
                                                $leadData = [
                                                    'name' => 'Contact from ' . $scrapeResult['company'],
                                                    'company' => $scrapeResult['company'],
                                                    'website' => $scrapeResult['url'],
                                                    'email' => null,
                                                    'phone' => $phone
                                                ];
                                            ?>
                                                <label class="contact-card">
                                                    <input type="checkbox" name="leads[]" class="lead-checkbox"
                                                           value='<?php echo htmlspecialchars(json_encode($leadData)); ?>' 
                                                           checked
                                                           onchange="updateSelectedCount()">
                                                    <div class="contact-info">
                                                        <div class="contact-field">
                                                            <span class="field-icon">📞</span>
                                                            <span><strong><?php echo htmlspecialchars($phone); ?></strong></span>
                                                        </div>
                                                        <div class="contact-field" style="font-size: 0.875rem; color: #718096;">
                                                            <span>Phone Contact</span>
                                                        </div>
                                                    </div>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="save_leads" class="btn btn-primary">
                                    Save Selected Leads
                                </button>
                                <a href="scraper.php" class="btn btn-secondary">Scrape Another</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            No email addresses or phone numbers found on this page.
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="alert alert-error">
                        ✗ Error: <?php echo htmlspecialchars($scrapeResult['message']); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>💡 Web Scraping Tips</h3>
            <ul>
                <li>Enter complete URLs including https://</li>
                <li>Works best on contact pages, about pages, and business websites</li>
                <li>The scraper extracts publicly visible email addresses and phone numbers</li>
                <li><strong>Each email and phone number can be individually selected</strong></li>
                <li><strong>Email and phone contacts are saved separately - not linked</strong></li>
                <li>Use Check/Uncheck All buttons to quickly select contacts</li>
                <li>Review and select which contacts to save to your lead database</li>
                <li>Some websites may block automated scraping - respect robots.txt</li>
            </ul>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function checkAll() {
            const checkboxes = document.querySelectorAll('.lead-checkbox');
            checkboxes.forEach(cb => cb.checked = true);
            updateSelectedCount();
        }
        
        function uncheckAll() {
            const checkboxes = document.querySelectorAll('.lead-checkbox');
            checkboxes.forEach(cb => cb.checked = false);
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.lead-checkbox');
            const checked = Array.from(checkboxes).filter(cb => cb.checked).length;
            const total = checkboxes.length;
            document.getElementById('selectedCount').textContent = `${checked} of ${total} selected`;
        }
        
        // Initialize count on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof updateSelectedCount === 'function') {
                updateSelectedCount();
            }
            if (typeof updateBulkCount === 'function') {
                updateBulkCount();
            }
        });
        
        // Bulk scraping functions
        function checkAllBulk() {
            const checkboxes = document.querySelectorAll('.bulk-contact-checkbox');
            checkboxes.forEach(cb => cb.checked = true);
            updateBulkCount();
        }
        
        function uncheckAllBulk() {
            const checkboxes = document.querySelectorAll('.bulk-contact-checkbox');
            checkboxes.forEach(cb => cb.checked = false);
            updateBulkCount();
        }
        
        function updateBulkCount() {
            const checkboxes = document.querySelectorAll('.bulk-contact-checkbox');
            const checked = Array.from(checkboxes).filter(cb => cb.checked).length;
            const total = checkboxes.length;
            const countElement = document.getElementById('selectedBulkCount');
            if (countElement) {
                countElement.textContent = `${checked} of ${total} selected`;
            }
        }
    </script>
</body>
</html>
