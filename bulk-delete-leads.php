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

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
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
