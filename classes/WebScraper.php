<?php
class WebScraper {
    
    public function scrapeWebsite($url) {
        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid URL'];
        }

        try {
            // Fetch website content
            $html = $this->fetchContent($url);
            
            if (!$html) {
                return ['success' => false, 'message' => 'Could not fetch website content'];
            }

            // Extract emails and phones
            $emails = $this->extractEmails($html);
            $phones = $this->extractPhones($html);
            $company = $this->extractCompanyName($html, $url);

            return [
                'success' => true,
                'url' => $url,
                'company' => $company,
                'emails' => array_unique($emails),
                'phones' => array_unique($phones)
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    private function fetchContent($url) {
        // Set up context for HTTP request
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'timeout' => 10
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);

        // Fetch content
        $html = @file_get_contents($url, false, $context);
        
        return $html;
    }

    private function extractEmails($html) {
        $emails = [];
        
        // Pattern to match email addresses
        $pattern = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';
        
        preg_match_all($pattern, $html, $matches);
        
        if (!empty($matches[0])) {
            foreach ($matches[0] as $email) {
                // Filter out common non-business emails
                if (!$this->isIgnoredEmail($email)) {
                    $emails[] = strtolower($email);
                }
            }
        }
        
        return $emails;
    }

    private function extractPhones($html) {
        $phones = [];
        
        // Patterns for phone numbers
        $patterns = [
            '/\+?1?\s*\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}/',  // US format
            '/\+?\d{1,4}[\s.-]?\(?\d{1,4}\)?[\s.-]?\d{1,4}[\s.-]?\d{1,9}/',  // International
        ];
        
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $html, $matches);
            if (!empty($matches[0])) {
                $phones = array_merge($phones, $matches[0]);
            }
        }
        
        return $phones;
    }

    private function extractCompanyName($html, $url) {
        // Try to extract from title tag
        if (preg_match('/<title>(.*?)<\/title>/i', $html, $matches)) {
            $title = trim($matches[1]);
            // Clean up common suffixes
            $title = preg_replace('/ - .*$/', '', $title);
            $title = preg_replace('/ \| .*$/', '', $title);
            return $title;
        }
        
        // Fallback to domain name
        $parsed = parse_url($url);
        $domain = $parsed['host'] ?? '';
        $domain = preg_replace('/^www\./', '', $domain);
        $domain = preg_replace('/\.[a-z]{2,}$/i', '', $domain);
        
        return ucfirst($domain);
    }

    private function isIgnoredEmail($email) {
        $ignoredDomains = [
            'example.com',
            'test.com',
            'wix.com',
            'wordpress.com',
            'sentry.io',
            'schema.org'
        ];
        
        $ignoredPrefixes = [
            'noreply@',
            'no-reply@',
            'donotreply@'
        ];
        
        // Check ignored domains
        foreach ($ignoredDomains as $domain) {
            if (strpos($email, $domain) !== false) {
                return true;
            }
        }
        
        // Check ignored prefixes
        foreach ($ignoredPrefixes as $prefix) {
            if (strpos($email, $prefix) === 0) {
                return true;
            }
        }
        
        return false;
    }
}
