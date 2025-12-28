<?php
session_start();
require_once 'config/database.php';
require_once 'classes/Campaign.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$campaign = new Campaign($db);

// Get all campaigns (no limit for export)
$campaigns = $campaign->getFiltered('', '', 100000, 0);

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=campaigns_export_' . date('Y-m-d_H-i-s') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add CSV headers
fputcsv($output, ['ID', 'Campaign Name', 'Subject', 'Status', 'Total Recipients', 'Sent Count', 'Created At']);

// Add data rows
foreach ($campaigns as $campaignItem) {
    fputcsv($output, [
        $campaignItem['id'],
        $campaignItem['name'],
        $campaignItem['subject'],
        $campaignItem['status'],
        $campaignItem['total_recipients'] ?? 0,
        $campaignItem['sent_count'] ?? 0,
        $campaignItem['created_at']
    ]);
}

fclose($output);
exit;
