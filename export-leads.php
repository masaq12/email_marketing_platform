<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Lead.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$lead = new Lead($db);

// Get all leads (no limit for export)
$leads = $lead->getAll(100000, 0);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=leads_export_' . date('Y-m-d_H-i-s') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add CSV headers
fputcsv($output, ['ID', 'Name', 'Company', 'Website', 'Email', 'Phone', 'Created At']);

// Add data rows
foreach ($leads as $leadItem) {
    fputcsv($output, [
        $leadItem['id'],
        $leadItem['name'],
        $leadItem['company'] ?? '',
        $leadItem['website'] ?? '',
        $leadItem['email'] ?? '',
        $leadItem['phone'] ?? '',
        $leadItem['created_at']
    ]);
}

fclose($output);
exit;
