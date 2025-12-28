<?php
class BulkWebsiteScraper {
    private $scraper;
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
        require_once 'WebScraper.php';
        $this->scraper = new WebScraper();
    }
    
    public function processCSV($filePath) {
        if (!file_exists($filePath)) {
            return ['success' => false, 'message' => 'File not found.'];
        }

        // Check file size (10MB limit for bulk scraping)
        if (filesize($filePath) > 10 * 1024 * 1024) {
            return ['success' => false, 'message' => 'File size exceeds 10MB limit.'];
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return ['success' => false, 'message' => 'Unable to open file.'];
        }

        $websites = [];
        $lineNumber = 0;
        $headers = [];

        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;
            
            // First line should be headers
            if ($lineNumber === 1) {
                $headers = array_map(function($header) {
                    return strtolower(trim($header));
                }, $data);
                
                // Check for website or url column
                if (!in_array('website', $headers) && !in_array('url', $headers)) {
                    fclose($handle);
                    return ['success' => false, 'message' => 'CSV must contain "website" or "url" column.'];
                }
                continue;
            }

            // Skip empty lines
            if (empty(array_filter($data))) {
                continue;
            }

            // Ensure data array has same length as headers
            if (count($data) !== count($headers)) {
                continue;
            }

            // Map data to associative array
            $row = array_combine($headers, $data);
            
            if ($row === false) {
                continue;
            }
            
            // Get website URL
            $url = $row['website'] ?? $row['url'] ?? '';
            $url = trim($url);
            
            // Skip if URL is empty
            if (empty($url)) {
                continue;
            }
            
            // Add http:// if no protocol specified
            if (!preg_match('/^https?:\/\//', $url)) {
                $url = 'https://' . $url;
            }
            
            // Validate URL
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                $websites[] = $url;
            }
        }

        fclose($handle);

        if (empty($websites)) {
            return ['success' => false, 'message' => 'No valid websites found in CSV.'];
        }

        return [
            'success' => true,
            'websites' => array_unique($websites),
            'total' => count(array_unique($websites))
        ];
    }
    
    public function scrapeWebsites($websites, $maxWebsites = 1000) {
        $results = [];
        $successCount = 0;
        $failCount = 0;
        $totalEmails = 0;
        $totalPhones = 0;
        
        // Limit to prevent timeout
        $websites = array_slice($websites, 0, $maxWebsites);
        
        foreach ($websites as $index => $url) {
            // Add delay to prevent overwhelming servers
            if ($index > 0 && $index % 10 === 0) {
                sleep(1); // 1 second delay every 10 requests
            }
            
            $result = $this->scraper->scrapeWebsite($url);
            
            if ($result['success']) {
                $successCount++;
                $emailCount = count($result['emails']);
                $phoneCount = count($result['phones']);
                $totalEmails += $emailCount;
                $totalPhones += $phoneCount;
                
                $results[] = [
                    'url' => $url,
                    'company' => $result['company'],
                    'emails' => $result['emails'],
                    'phones' => $result['phones'],
                    'email_count' => $emailCount,
                    'phone_count' => $phoneCount,
                    'success' => true
                ];
            } else {
                $failCount++;
                $results[] = [
                    'url' => $url,
                    'success' => false,
                    'error' => $result['message'] ?? 'Unknown error'
                ];
            }
        }
        
        return [
            'success' => true,
            'results' => $results,
            'summary' => [
                'total_websites' => count($websites),
                'successful' => $successCount,
                'failed' => $failCount,
                'total_emails' => $totalEmails,
                'total_phones' => $totalPhones
            ]
        ];
    }
    
    public function saveContactsToLeads($results) {
        require_once 'Lead.php';
        $lead = new Lead($this->db);
        
        $savedCount = 0;
        $skippedCount = 0;
        
        foreach ($results as $result) {
            if (!$result['success']) {
                continue;
            }
            
            // Save email contacts
            foreach ($result['emails'] as $email) {
                $lead->name = 'Contact from ' . $result['company'];
                $lead->company = $result['company'];
                $lead->website = $result['url'];
                $lead->email = $email;
                $lead->phone = null;
                
                if ($lead->create()) {
                    $savedCount++;
                } else {
                    $skippedCount++;
                }
            }
            
            // Save phone contacts
            foreach ($result['phones'] as $phone) {
                $lead->name = 'Contact from ' . $result['company'];
                $lead->company = $result['company'];
                $lead->website = $result['url'];
                $lead->email = null;
                $lead->phone = $phone;
                
                if ($lead->create()) {
                    $savedCount++;
                } else {
                    $skippedCount++;
                }
            }
        }
        
        return [
            'saved' => $savedCount,
            'skipped' => $skippedCount
        ];
    }
}
