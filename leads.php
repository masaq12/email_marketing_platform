<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Lead.php';
require_once 'includes/pagination.php';

$database = new Database();
$db = $database->getConnection();
$lead = new Lead($db);

$action = $_GET['action'] ?? 'list';
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_lead'])) {
        $lead->name = $_POST['name'];
        $lead->company = $_POST['company'];
        $lead->website = $_POST['website'];
        $lead->email = $_POST['email'];
        $lead->phone = $_POST['phone'];
        
        if ($lead->create()) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Lead created successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to create lead. Email may already exist.'];
        }
        header('Location: leads.php');
        exit;
    }
    
    if (isset($_POST['update_lead'])) {
        $lead->id = $_POST['id'];
        $lead->name = $_POST['name'];
        $lead->company = $_POST['company'];
        $lead->website = $_POST['website'];
        $lead->email = $_POST['email'];
        $lead->phone = $_POST['phone'];
        
        if ($lead->update()) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Lead updated successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to update lead.'];
        }
        header('Location: leads.php');
        exit;
    }
    
    if (isset($_POST['delete_lead'])) {
        if ($lead->delete($_POST['id'])) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Lead deleted successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to delete lead.'];
        }
        header('Location: leads.php');
        exit;
    }
    
    // Handle bulk delete
    if (isset($_POST['bulk_delete'])) {
        if (!empty($_POST['selected_leads'])) {
            $deletedCount = 0;
            foreach ($_POST['selected_leads'] as $leadId) {
                if ($lead->delete($leadId)) {
                    $deletedCount++;
                }
            }
            $_SESSION['message'] = [
                'type' => 'success',
                'text' => "Successfully deleted {$deletedCount} lead(s)."
            ];
        } else {
            $_SESSION['message'] = [
                'type' => 'error',
                'text' => 'No leads selected for deletion.'
            ];
        }
        header('Location: leads.php');
        exit;
    }
    
    // Handle CSV Import
    if (isset($_POST['import_csv'])) {
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $result = $lead->importFromCSV($_FILES['csv_file']['tmp_name']);
            $_SESSION['message'] = [
                'type' => $result['success'] ? 'success' : 'error', 
                'text' => $result['message']
            ];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Please select a valid CSV file.'];
        }
        header('Location: leads.php');
        exit;
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$filterCompany = $_GET['company'] ?? '';

// Get filtered leads
if (!empty($search) || !empty($filterCompany)) {
    $leads = $lead->getFiltered($search, $filterCompany, $perPage, $offset);
    $totalLeads = $lead->countFiltered($search, $filterCompany);
} else {
    $leads = $lead->getAll($perPage, $offset);
    $totalLeads = $lead->count();
}

$totalPages = ceil($totalLeads / $perPage);

// Get unique companies for filter
$companies = $lead->getUniqueCompanies();

// Get single lead for edit
$editLead = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editLead = $lead->getById($_GET['id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads - Email Marketing Platform</title>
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
            <h1>Leads Management</h1>
            <div class="page-actions">
                <?php if ($action !== 'create' && $action !== 'edit' && $action !== 'import'): ?>
                    <a href="export-leads.php" class="btn btn-secondary" style="background: #48bb78;">
                        📥 Export to CSV
                    </a>
                    <a href="leads.php?action=import" class="btn btn-secondary">Import CSV</a>
                    <a href="leads.php?action=create" class="btn btn-primary">Add New Lead</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($action === 'import'): ?>
            <div class="form-container">
                <h2>Import Leads from CSV</h2>
                <div class="info-box">
                    <h3>📋 CSV Format Requirements</h3>
                    <p>Your CSV file should have the following columns (in any order):</p>
                    <ul>
                        <li><strong>name</strong> - Contact name (required)</li>
                        <li><strong>email</strong> - Email address (required)</li>
                        <li><strong>company</strong> - Company name (optional)</li>
                        <li><strong>website</strong> - Website URL (optional)</li>
                        <li><strong>phone</strong> - Phone number (optional)</li>
                    </ul>
                    <p><strong>Example:</strong></p>
                    <pre style="background: #f5f5f5; padding: 10px; border-radius: 4px;">name,email,company,website,phone
John Doe,john@example.com,Acme Corp,https://acme.com,555-0123
Jane Smith,jane@example.com,Tech Inc,https://techinc.com,555-0124</pre>
                    <div style="margin-top: 1rem;">
                        <a href="download-sample-csv.php" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <span>📥</span> Download Sample CSV File
                        </a>
                    </div>
                </div>
                
                <form method="POST" action="leads.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="csv_file">Select CSV File *</label>
                        <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                        <small>Maximum file size: 5MB</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="import_csv" class="btn btn-primary">Import Leads</button>
                        <a href="leads.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
        <?php elseif ($action === 'create' || $action === 'edit'): ?>
            <div class="form-container">
                <h2><?php echo $action === 'create' ? 'Create New Lead' : 'Edit Lead'; ?></h2>
                <form method="POST" action="leads.php">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="id" value="<?php echo $editLead['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="name">Name *</label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo $editLead['name'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="company">Company</label>
                        <input type="text" id="company" name="company" 
                               value="<?php echo $editLead['company'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="website">Website</label>
                        <input type="url" id="website" name="website" 
                               value="<?php echo $editLead['website'] ?? ''; ?>"
                               placeholder="https://example.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo $editLead['email'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo $editLead['phone'] ?? ''; ?>"
                               placeholder="+1-555-0123">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="<?php echo $action === 'create' ? 'create_lead' : 'update_lead'; ?>" 
                                class="btn btn-primary">
                            <?php echo $action === 'create' ? 'Create Lead' : 'Update Lead'; ?>
                        </button>
                        <a href="leads.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Search and Filter Section -->
            <div class="search-filter-section">
                <form method="GET" action="leads.php" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="search" placeholder="Search by name, email, company, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                    
                    <div class="filter-group">
                        <select name="company" class="filter-select" onchange="this.form.submit()">
                            <option value="">All Companies</option>
                            <?php foreach ($companies as $company): ?>
                                <?php if (!empty($company['company'])): ?>
                                    <option value="<?php echo htmlspecialchars($company['company']); ?>"
                                            <?php echo $filterCompany === $company['company'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($company['company']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        
                        <?php if (!empty($search) || !empty($filterCompany)): ?>
                            <a href="leads.php" class="btn btn-secondary">Clear Filters</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="table-container">
                <div class="table-header">
                    <p>Total Leads: <?php echo number_format($totalLeads); ?></p>
                </div>
                
                <?php if (empty($leads)): ?>
                    <div class="empty-state">
                        <?php if (!empty($search) || !empty($filterCompany)): ?>
                            <p>No leads found matching your filters. <a href="leads.php">Clear filters</a></p>
                        <?php else: ?>
                            <p>No leads yet. <a href="leads.php?action=create">Add your first lead</a> or <a href="leads.php?action=import">import from CSV</a>.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Bulk Actions -->
                    <form method="POST" action="leads.php" id="bulkActionsForm">
                        <div style="margin-bottom: 1rem; padding: 1rem; background: #f7fafc; border-radius: 8px; display: flex; gap: 1rem; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="selectAll" onchange="toggleAllLeads(this)" style="width: 18px; height: 18px; cursor: pointer;">
                                <span style="font-weight: 500;">Select All</span>
                            </label>
                            <button type="submit" name="bulk_delete" class="btn btn-sm btn-danger" 
                                    onclick="return confirm('Are you sure you want to delete selected leads?');"
                                    style="margin-left: auto;">
                                🗑️ Delete Selected (<span id="selectedCount">0</span>)
                            </button>
                        </div>
                        
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">Select</th>
                                    <th>Name</th>
                                    <th>Company</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leads as $leadItem): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_leads[]" 
                                                   value="<?php echo $leadItem['id']; ?>" 
                                                   class="lead-checkbox"
                                                   onchange="updateSelectedCount()"
                                                   style="width: 18px; height: 18px; cursor: pointer;">
                                        </td>
                                        <td><?php echo htmlspecialchars($leadItem['name']); ?></td>
                                        <td><?php echo htmlspecialchars($leadItem['company'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($leadItem['email']); ?></td>
                                        <td><?php echo htmlspecialchars($leadItem['phone'] ?? '-'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($leadItem['created_at'])); ?></td>
                                        <td class="actions">
                                            <a href="leads.php?action=edit&id=<?php echo $leadItem['id']; ?>" 
                                               class="btn btn-sm btn-secondary">Edit</a>
                                            <form method="POST" style="display:inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this lead?');">
                                                <input type="hidden" name="id" value="<?php echo $leadItem['id']; ?>">
                                                <button type="submit" name="delete_lead" 
                                                        class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                    
                    <!-- Pagination -->
                    <?php 
                    echo renderPagination($page, $totalPages, [
                        'search' => $search,
                        'company' => $filterCompany
                    ]);
                    ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function toggleAllLeads(checkbox) {
            const checkboxes = document.querySelectorAll('.lead-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
            updateSelectedCount();
        }
        
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.lead-checkbox:checked');
            const count = checkboxes.length;
            document.getElementById('selectedCount').textContent = count;
            
            // Update select all checkbox
            const selectAllCheckbox = document.getElementById('selectAll');
            const allCheckboxes = document.querySelectorAll('.lead-checkbox');
            if (selectAllCheckbox && allCheckboxes.length > 0) {
                selectAllCheckbox.checked = count === allCheckboxes.length;
            }
        }
    </script>
</body>
</html>
