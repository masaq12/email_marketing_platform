<?php
class OutlookAccount {
    private $conn;
    private $table = "outlook_accounts";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAvailableAccount() {
        // Reset daily counters if needed
        $this->resetDailyCounters();
        
        // Get an account that hasn't reached daily limit
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE is_active = 1 AND sent_today < daily_limit 
                  ORDER BY sent_today ASC 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function incrementSentCount($account_id) {
        $query = "UPDATE " . $this->table . " 
                  SET sent_today = sent_today + 1 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $account_id);
        
        return $stmt->execute();
    }

    private function resetDailyCounters() {
        $query = "UPDATE " . $this->table . " 
                  SET sent_today = 0, last_reset_date = CURDATE() 
                  WHERE last_reset_date < CURDATE() OR last_reset_date IS NULL";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute();
    }

    public function getAll() {
        $query = "SELECT id, email, daily_limit, sent_today, is_active, 
                         last_reset_date, created_at 
                  FROM " . $this->table . " 
                  ORDER BY id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getFiltered($search = '', $status = '', $limit = 20, $offset = 0) {
        $query = "SELECT id, email, daily_limit, sent_today, is_active, 
                         last_reset_date, created_at 
                  FROM " . $this->table . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND email LIKE :search";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($status)) {
            if ($status === 'active') {
                $query .= " AND is_active = 1";
            } elseif ($status === 'inactive') {
                $query .= " AND is_active = 0";
            }
        }
        
        $query .= " ORDER BY id LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function countFiltered($search = '', $status = '') {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND email LIKE :search";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($status)) {
            if ($status === 'active') {
                $query .= " AND is_active = 1";
            } elseif ($status === 'inactive') {
                $query .= " AND is_active = 0";
            }
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['total'];
    }

    public function create($email, $password, $daily_limit = 300) {
        $query = "INSERT INTO " . $this->table . " 
                  (email, password, daily_limit) 
                  VALUES (:email, :password, :daily_limit)";
        
        $stmt = $this->conn->prepare($query);
        
        // In production, encrypt the password properly
        $encrypted_password = base64_encode($password);
        
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $encrypted_password);
        $stmt->bindParam(":daily_limit", $daily_limit);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function toggleActive($id) {
        $query = "UPDATE " . $this->table . " 
                  SET is_active = NOT is_active 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }
}
