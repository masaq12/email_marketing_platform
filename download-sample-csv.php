<?php
/**
 * Download Sample CSV File
 * This file generates and downloads a sample CSV file for leads import
 */

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=sample_leads_import.csv');
header('Pragma: no-cache');
header('Expires: 0');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8 Excel compatibility
// fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
fputcsv($output, ['name', 'email', 'company', 'website', 'phone']);

// Sample data rows
$sampleData = [
    ['John Doe', 'john.doe@example.com', 'Acme Corporation', 'https://acme.com', '+1-555-0123'],
    ['Jane Smith', 'jane.smith@techcorp.com', 'Tech Corporation', 'https://techcorp.com', '+1-555-0124'],
    ['Robert Johnson', 'robert.j@startup.io', 'Startup Innovations', 'https://startup.io', '+1-555-0125'],
    ['Emily Davis', 'emily.davis@consulting.com', 'Davis Consulting Group', 'https://consulting.com', '+1-555-0126'],
    ['Michael Brown', 'michael.brown@business.net', 'Brown & Associates', 'https://business.net', '+1-555-0127'],
    ['Sarah Wilson', 'sarah.w@agency.com', 'Creative Agency', 'https://agency.com', '+1-555-0128'],
    ['David Lee', 'david.lee@solutions.com', 'Tech Solutions Inc', 'https://solutions.com', '+1-555-0129'],
    ['Lisa Anderson', 'lisa.anderson@marketing.com', 'Anderson Marketing', 'https://marketing.com', '+1-555-0130'],
    ['James Taylor', 'james.t@enterprises.com', 'Taylor Enterprises', 'https://enterprises.com', '+1-555-0131'],
    ['Maria Garcia', 'maria.garcia@services.com', 'Professional Services LLC', 'https://services.com', '+1-555-0132']
];

// Write sample data
foreach ($sampleData as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>
