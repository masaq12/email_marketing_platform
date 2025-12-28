<?php
class Campaign {
    private $conn;
    private $table = "campaigns";

    public $id;
    public $name;
    public $subject;
    public $body;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  (name, subject, body, status) 
                  VALUES (:name, :subject, :body, :status)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":subject", $this->subject);
        $stmt->bindParam(":body", $this->body);
        $stmt->bindParam(":status", $this->status);
        
        if($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getAll() {
        $query = "SELECT c.*, 
                         COUNT(DISTINCT cr.id) as total_recipients,
                         SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) as sent_count
                  FROM " . $this->table . " c
                  LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
                  GROUP BY c.id
                  ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getFiltered($search = '', $status = '', $limit = 20, $offset = 0) {
        $query = "SELECT c.*, 
                         COUNT(DISTINCT cr.id) as total_recipients,
                         SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) as sent_count
                  FROM " . $this->table . " c
                  LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
                  WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (c.name LIKE :search OR c.subject LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($status)) {
            $query .= " AND c.status = :status";
            $params[':status'] = $status;
        }
        
        $query .= " GROUP BY c.id ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";
        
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
            $query .= " AND (name LIKE :search OR subject LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($status)) {
            $query .= " AND status = :status";
            $params[':status'] = $status;
        }
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $row = $stmt->fetch();
        return $row['total'];
    }

    public function getById($id) {
        $query = "SELECT c.*, 
                         COUNT(DISTINCT cr.id) as total_recipients,
                         SUM(CASE WHEN cr.status = 'sent' THEN 1 ELSE 0 END) as sent_count
                  FROM " . $this->table . " c
                  LEFT JOIN campaign_recipients cr ON c.id = cr.campaign_id
                  WHERE c.id = :id
                  GROUP BY c.id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function addRecipients($campaign_id, $lead_ids) {
        $query = "INSERT INTO campaign_recipients (campaign_id, lead_id, status) 
                  VALUES (:campaign_id, :lead_id, 'pending')";
        
        $stmt = $this->conn->prepare($query);
        
        $count = 0;
        foreach($lead_ids as $lead_id) {
            $stmt->bindParam(":campaign_id", $campaign_id);
            $stmt->bindParam(":lead_id", $lead_id);
            if($stmt->execute()) {
                $count++;
            }
        }
        
        // Update total recipients
        $updateQuery = "UPDATE campaigns SET total_recipients = :count WHERE id = :campaign_id";
        $updateStmt = $this->conn->prepare($updateQuery);
        $updateStmt->bindParam(":count", $count);
        $updateStmt->bindParam(":campaign_id", $campaign_id);
        $updateStmt->execute();
        
        return $count;
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    public function getRecipients($campaign_id) {
        $query = "SELECT cr.*, l.name, l.email, l.company, oa.email as sender_email,
                         cr.open_count, cr.click_count, cr.first_opened_at, cr.first_clicked_at
                  FROM campaign_recipients cr
                  JOIN leads l ON cr.lead_id = l.id
                  LEFT JOIN outlook_accounts oa ON cr.outlook_account_id = oa.id
                  WHERE cr.campaign_id = :campaign_id
                  ORDER BY cr.id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":campaign_id", $campaign_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }
}
