<?php
/**
 * Generate pagination HTML with page numbers
 * 
 * @param int $currentPage Current page number
 * @param int $totalPages Total number of pages
 * @param array $params Additional URL parameters (search, filters, etc.)
 * @return string HTML for pagination
 */
function renderPagination($currentPage, $totalPages, $params = []) {
    if ($totalPages <= 1) {
        return '';
    }
    
    // Build query string from parameters
    $queryParams = [];
    foreach ($params as $key => $value) {
        if (!empty($value)) {
            $queryParams[] = urlencode($key) . '=' . urlencode($value);
        }
    }
    $queryString = !empty($queryParams) ? '&' . implode('&', $queryParams) : '';
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="?page=' . ($currentPage - 1) . $queryString . '" class="btn btn-sm btn-secondary">← Previous</a>';
    } else {
        $html .= '<span class="btn btn-sm btn-secondary" style="opacity: 0.5; cursor: not-allowed;">← Previous</span>';
    }
    
    // Page numbers
    $html .= '<div class="page-numbers">';
    
    // Determine which page numbers to show
    $range = 2; // Number of pages to show on each side of current page
    
    // Always show first page
    if ($currentPage > $range + 2) {
        $html .= '<a href="?page=1' . $queryString . '" class="page-number">1</a>';
        if ($currentPage > $range + 3) {
            $html .= '<span class="page-number dots">...</span>';
        }
    }
    
    // Show pages around current page
    for ($i = max(1, $currentPage - $range); $i <= min($totalPages, $currentPage + $range); $i++) {
        if ($i == $currentPage) {
            $html .= '<span class="page-number active">' . $i . '</span>';
        } else {
            $html .= '<a href="?page=' . $i . $queryString . '" class="page-number">' . $i . '</a>';
        }
    }
    
    // Always show last page
    if ($currentPage < $totalPages - $range - 1) {
        if ($currentPage < $totalPages - $range - 2) {
            $html .= '<span class="page-number dots">...</span>';
        }
        $html .= '<a href="?page=' . $totalPages . $queryString . '" class="page-number">' . $totalPages . '</a>';
    }
    
    $html .= '</div>';
    
    // Page info
    $html .= '<span class="page-info">Page ' . $currentPage . ' of ' . $totalPages . '</span>';
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="?page=' . ($currentPage + 1) . $queryString . '" class="btn btn-sm btn-secondary">Next →</a>';
    } else {
        $html .= '<span class="btn btn-sm btn-secondary" style="opacity: 0.5; cursor: not-allowed;">Next →</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}
?>
