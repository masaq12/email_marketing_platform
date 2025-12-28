<?php
/**
 * System Configuration Checker
 * Verifies that all requirements are met
 */

header('Content-Type: application/json');

$checks = [];
$allPassed = true;

// Check PHP Version
$phpVersion = phpversion();
$phpOk = version_compare($phpVersion, '8.0.0', '>=');
$checks[] = [
    'name' => 'PHP Version',
    'required' => '8.0+',
    'current' => $phpVersion,
    'status' => $phpOk ? 'pass' : 'fail',
    'message' => $phpOk ? 'PHP version is sufficient' : 'PHP 8.0 or higher required'
];
if (!$phpOk) $allPassed = false;

// Check PDO Extension
$pdoInstalled = extension_loaded('pdo') && extension_loaded('pdo_mysql');
$checks[] = [
    'name' => 'PDO MySQL Extension',
    'required' => 'Enabled',
    'current' => $pdoInstalled ? 'Enabled' : 'Disabled',
    'status' => $pdoInstalled ? 'pass' : 'fail',
    'message' => $pdoInstalled ? 'PDO MySQL is available' : 'PDO MySQL extension must be enabled'
];
if (!$pdoInstalled) $allPassed = false;

// Check database connection
$dbConnected = false;
$dbMessage = '';
try {
    require_once 'config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        $dbConnected = true;
        $dbMessage = 'Database connection successful';
        
        // Check if tables exist
        $tables = ['leads', 'campaigns', 'outlook_accounts', 'campaign_recipients'];
        $missingTables = [];
        
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if (!$result || $result->rowCount() === 0) {
                $missingTables[] = $table;
            }
        }
        
        if (!empty($missingTables)) {
            $dbConnected = false;
            $dbMessage = 'Missing tables: ' . implode(', ', $missingTables);
        }
    }
} catch (Exception $e) {
    $dbMessage = 'Connection error: ' . $e->getMessage();
}

$checks[] = [
    'name' => 'Database Connection',
    'required' => 'Connected with all tables',
    'current' => $dbConnected ? 'Connected' : 'Failed',
    'status' => $dbConnected ? 'pass' : 'fail',
    'message' => $dbMessage
];
if (!$dbConnected) $allPassed = false;

// Check write permissions
$writeable = is_writable(__DIR__);
$checks[] = [
    'name' => 'Directory Permissions',
    'required' => 'Writeable',
    'current' => $writeable ? 'Writeable' : 'Read-only',
    'status' => $writeable ? 'pass' : 'warning',
    'message' => $writeable ? 'Directory has write permissions' : 'Directory should be writeable for logs/cache'
];

// Check required files
$requiredFiles = [
    'config/database.php',
    'classes/Lead.php',
    'classes/Campaign.php',
    'classes/OutlookAccount.php',
    'classes/EmailSender.php',
    'classes/WebScraper.php',
    'index.php',
    'leads.php',
    'campaigns.php',
    'accounts.php',
    'scraper.php'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        $missingFiles[] = $file;
    }
}

$filesOk = empty($missingFiles);
$checks[] = [
    'name' => 'Required Files',
    'required' => 'All files present',
    'current' => $filesOk ? 'Complete' : count($missingFiles) . ' missing',
    'status' => $filesOk ? 'pass' : 'fail',
    'message' => $filesOk ? 'All required files are present' : 'Missing: ' . implode(', ', $missingFiles)
];
if (!$filesOk) $allPassed = false;

// Check PHP functions
$requiredFunctions = ['curl_init', 'json_encode', 'file_get_contents'];
$missingFunctions = [];
foreach ($requiredFunctions as $func) {
    if (!function_exists($func)) {
        $missingFunctions[] = $func;
    }
}

$functionsOk = empty($missingFunctions);
$checks[] = [
    'name' => 'Required PHP Functions',
    'required' => 'All available',
    'current' => $functionsOk ? 'Available' : count($missingFunctions) . ' missing',
    'status' => $functionsOk ? 'pass' : 'fail',
    'message' => $functionsOk ? 'All required functions available' : 'Missing: ' . implode(', ', $missingFunctions)
];
if (!$functionsOk) $allPassed = false;

// Output results
echo json_encode([
    'success' => $allPassed,
    'timestamp' => date('Y-m-d H:i:s'),
    'checks' => $checks,
    'summary' => [
        'total' => count($checks),
        'passed' => count(array_filter($checks, fn($c) => $c['status'] === 'pass')),
        'failed' => count(array_filter($checks, fn($c) => $c['status'] === 'fail')),
        'warnings' => count(array_filter($checks, fn($c) => $c['status'] === 'warning'))
    ]
], JSON_PRETTY_PRINT);
