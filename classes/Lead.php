<?php
class Lead {
    private $conn;
    private $table = "leads";

    public $id;
    public $name;
    public $company;
    public $website;
    public $email;
    public $phone;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        // Skip if no email and no phone
        if (empty($this->email) && empty($this->phone)) {
            return false;
        }
        
        // Handle duplicate emails gracefully
        if (!empty($this->email)) {
            $checkQuery = "SELECT id FROM " . $this->table . " WHERE email = :email";
            $checkStmt = $this->conn->prepare($checkQuery);
            $checkStmt->bindParam(":email", $this->email);
            $checkStmt->execute();
            if ($checkStmt->fetch()) {
                return false; // Duplicate email, skip
            }
        }
        
        $query = "INSERT INTO " . $this->table . " 
                  (name, company, website, email, phone) 
                  VALUES (:name, :company, :website, :email, :phone)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":company", $this->company);
        $stmt->bindParam(":website", $this->website);
        
        // Bind email as null if empty
        $email = !empty($this->email) ? $this->email : null;
        $stmt->bindParam(":email", $email);
        
        $stmt->bindParam(":phone", $this->phone);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getAll($limit = 100, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . " 
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getAllEmail($limit = 100, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE email IS NOT null
                  ORDER BY created_at DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getFiltered($search = '', $company = '', $limit = 20, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search OR company LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($company)) {
            $query .= " AND company = :company";
            $params[':company'] = $company;
        }
        
        $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function countFiltered($search = '', $company = '') {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search OR company LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($company)) {
            $query .= " AND company = :company";
            $params[':company'] = $company;
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['total'];
    }

    public function getUniqueCompanies() {
        $query = "SELECT DISTINCT company FROM " . $this->table . " 
                  WHERE company IS NOT NULL AND company != '' 
                  ORDER BY company ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET name = :name, 
                      company = :company, 
                      website = :website, 
                      email = :email, 
                      phone = :phone 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":company", $this->company);
        $stmt->bindParam(":website", $this->website);
        
        // Bind email as null if empty
        $email = !empty($this->email) ? $this->email : null;
        $stmt->bindParam(":email", $email);
        
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":id", $this->id);
        
        return $stmt->execute();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    public function count() {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['total'];
    }

    public function search($keyword) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE name LIKE :keyword 
                     OR company LIKE :keyword 
                     OR email LIKE :keyword 
                     OR phone LIKE :keyword 
                  ORDER BY created_at DESC 
                  LIMIT 100";
        
        $stmt = $this->conn->prepare($query);
        $searchTerm = "%{$keyword}%";
        $stmt->bindParam(":keyword", $searchTerm);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function importFromCSV($filePath) {
        if (!file_exists($filePath)) {
            return ['success' => false, 'message' => 'File not found.'];
        }

        // Check file size (5MB limit)
        if (filesize($filePath) > 5 * 1024 * 1024) {
            return ['success' => false, 'message' => 'File size exceeds 5MB limit.'];
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return ['success' => false, 'message' => 'Unable to open file.'];
        }

        $imported = 0;
        $skipped = 0;
        $errors = 0;
        $lineNumber = 0;
        $headers = [];

        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;
            
            // First line should be headers
            if ($lineNumber === 1) {
                // Clean headers: trim whitespace and convert to lowercase
                $headers = array_map(function($header) {
                    return strtolower(trim($header));
                }, $data);
                
                // Validate required columns
                if (!in_array('name', $headers) || !in_array('email', $headers)) {
                    fclose($handle);
                    return ['success' => false, 'message' => 'CSV must contain "name" and "email" columns.'.json_encode($headers)];
                }
                continue;
            }

            // Skip empty lines
            if (empty(array_filter($data))) {
                continue;
            }

            // Ensure data array has same length as headers
            if (count($data) !== count($headers)) {
                $skipped++;
                continue;
            }

            // Map data to associative array
            $row = array_combine($headers, $data);
            
            // Check if array_combine failed
            if ($row === false) {
                $skipped++;
                continue;
            }
            
            // Skip if required fields are empty
            if (empty(trim($row['name'])) || empty(trim($row['email']))) {
                $skipped++;
                continue;
            }

            // Prepare lead data
            $this->name = trim($row['name']);
            $this->email = trim($row['email']);
            $this->company = isset($row['company']) ? trim($row['company']) : null;
            $this->website = isset($row['website']) ? trim($row['website']) : null;
            $this->phone = isset($row['phone']) ? trim($row['phone']) : null;

            // Validate email format
            if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            // Try to create the lead
            if ($this->create()) {
                $imported++;
            } else {
                $skipped++; // Likely duplicate email
            }
        }

        fclose($handle);

        $message = "Import completed: {$imported} leads imported";
        if ($skipped > 0) {
            $message .= ", {$skipped} skipped (duplicates or invalid data)";
        }
        $message .= ".";

        return [
            'success' => true,
            'message' => $message,
            'imported' => $imported,
            'skipped' => $skipped
        ];
    }
}
