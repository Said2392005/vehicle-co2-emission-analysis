<?php
/**
 * Assessment Test Management Class
 * Handles emission prediction tests, compliance checking, and reporting
 */

class AssessmentTest {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
    }
    
    /**
     * Create new emission assessment test
     */
    public function createTest($user_id, $engine_size, $cylinders, $fuel_city, $fuel_hwy, $fuel_comb, $model_used = 'Random Forest', $vehicle_id = null, $test_notes = '') {
        
        // Validate inputs
        if ($engine_size < 0.5 || $engine_size > 10.0) {
            return ['success' => false, 'message' => 'Engine size must be between 0.5 and 10.0 L'];
        }
        
        if ($cylinders < 2 || $cylinders > 16) {
            return ['success' => false, 'message' => 'Cylinders must be between 2 and 16'];
        }
        
        if ($fuel_city < 2.0 || $fuel_city > 30.0) {
            return ['success' => false, 'message' => 'City fuel must be between 2.0 and 30.0 L/100km'];
        }
        
        if ($fuel_hwy < 2.0 || $fuel_hwy > 30.0) {
            return ['success' => false, 'message' => 'Highway fuel must be between 2.0 and 30.0 L/100km'];
        }
        
        if ($fuel_comb < 2.0 || $fuel_comb > 30.0) {
            return ['success' => false, 'message' => 'Combined fuel must be between 2.0 and 30.0 L/100km'];
        }
        
        // Call ML API for prediction
        $ml_result = $this->callMLAPI($engine_size, $cylinders, $fuel_city, $fuel_hwy, $fuel_comb, $model_used);
        
        if (!$ml_result['success']) {
            return ['success' => false, 'message' => 'Failed to get prediction: ' . $ml_result['message']];
        }
        
        $predicted_co2 = $ml_result['prediction'];
        $confidence = $ml_result['confidence'] ?? 0;
        $rf_pred = $ml_result['rf_prediction'] ?? null;
        $lr_pred = $ml_result['lr_prediction'] ?? null;
        
        // Classify risk
        $risk_class = getRiskClassification($predicted_co2);
        $risk_category = $risk_class['risk'];
        
        // Generate unique test code
        $test_code = 'TEST-' . date('YmdHis') . '-' . substr(uniqid(), -6);
        
        // Begin transaction
        $this->db->beginTransaction();
        
        try {
            // Insert test record
            $this->db->prepare("INSERT INTO assessment_tests (
                user_id, vehicle_id, test_code, engine_size, cylinders,
                fuel_consumption_city, fuel_consumption_highway, fuel_consumption_combined,
                model_used, predicted_co2, risk_category, confidence_score,
                comparison_rf_model, comparison_lr_model, test_notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $this->db->bind('i', $user_id);
            $this->db->bind('i', $vehicle_id);
            $this->db->bind('s', $test_code);
            $this->db->bind('d', $engine_size);
            $this->db->bind('i', $cylinders);
            $this->db->bind('d', $fuel_city);
            $this->db->bind('d', $fuel_hwy);
            $this->db->bind('d', $fuel_comb);
            $this->db->bind('s', $model_used);
            $this->db->bind('d', $predicted_co2);
            $this->db->bind('s', $risk_category);
            $this->db->bind('d', $confidence);
            $this->db->bind('d', $rf_pred);
            $this->db->bind('d', $lr_pred);
            $this->db->bind('s', $test_notes);
            
            $this->db->execute();
            $test_id = $this->db->lastInsertId();
            
            // Create compliance records
            foreach (['CARB_Canada', 'EU6d', 'EPA_USA'] as $standard) {
                $is_compliant = isCompliant($predicted_co2, $standard);
                
                $this->db->prepare("INSERT INTO compliance_events (test_id, user_id, compliance_type, is_compliant, predicted_value, threshold_value) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
                
                $threshold = COMPLIANCE_STANDARDS[$standard]['threshold'] ?? COMPLIANCE_STANDARDS[$standard]['threshold_high'] ?? 300;
                
                $this->db->bind('i', $test_id);
                $this->db->bind('i', $user_id);
                $this->db->bind('s', $standard);
                $this->db->bind('b', $is_compliant);
                $this->db->bind('d', $predicted_co2);
                $this->db->bind('d', $threshold);
                
                $this->db->execute();
            }
            
            // Log action
            $this->logTestAction($user_id, 'create_test', $test_id, null, ['engine_size' => $engine_size, 'co2' => $predicted_co2]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Test created successfully',
                'test_id' => $test_id,
                'test_code' => $test_code,
                'predicted_co2' => $predicted_co2,
                'risk_category' => $risk_category,
                'confidence' => $confidence
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Error creating test: ' . $e->getMessage()];
        }
    }
    
    /**
     * Call Python ML API for prediction
     */
    private function callMLAPI($engine_size, $cylinders, $fuel_city, $fuel_hwy, $fuel_comb, $model_used) {
        $url = ML_API_URL . ML_API_PREDICT_ENDPOINT;
        
        $data = [
            'engine_size' => $engine_size,
            'cylinders' => $cylinders,
            'fuel_city' => $fuel_city,
            'fuel_hwy' => $fuel_hwy,
            'fuel_comb' => $fuel_comb,
            'model' => $model_used
        ];
        
        $options = [
            'http' => [
                'method' => 'POST',
                'header' => 'Content-type: application/json',
                'content' => json_encode($data),
                'timeout' => ML_API_TIMEOUT
            ]
        ];
        
        $context = stream_context_create($options);
        
        try {
            $result = @file_get_contents($url, false, $context);
            
            if ($result === false) {
                return ['success' => false, 'message' => 'ML API unavailable'];
            }
            
            $response = json_decode($result, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['success' => false, 'message' => 'Invalid response from ML API'];
            }
            
            if (!isset($response['prediction'])) {
                return ['success' => false, 'message' => 'No prediction in response'];
            }
            
            return [
                'success' => true,
                'prediction' => (float)$response['prediction'],
                'confidence' => $response['confidence'] ?? 0.95,
                'rf_prediction' => $response['rf_prediction'] ?? null,
                'lr_prediction' => $response['lr_prediction'] ?? null
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error calling ML API: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get test by ID
     */
    public function getTest($test_id) {
        $this->db->prepare("SELECT * FROM assessment_tests WHERE test_id = ?");
        $this->db->bind('i', $test_id);
        $this->db->execute();
        
        return $this->db->getResult();
    }
    
    /**
     * Get user's tests with filtering
     */
    public function getUserTests($user_id, $filters = []) {
        $query = "SELECT * FROM assessment_tests WHERE user_id = ?";
        $types = 'i';
        $params = [$user_id];
        
        // Add filters
        if (isset($filters['risk_category']) && !empty($filters['risk_category'])) {
            $query .= " AND risk_category = ?";
            $types .= 's';
            $params[] = $filters['risk_category'];
        }
        
        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $query .= " AND DATE(created_at) >= ?";
            $types .= 's';
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $query .= " AND DATE(created_at) <= ?";
            $types .= 's';
            $params[] = $filters['date_to'];
        }
        
        $query .= " ORDER BY created_at DESC";
        
        // Add limit
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $types .= 'i';
            $params[] = (int)$filters['limit'];
        }
        
        $this->db->prepare($query);
        
        // Bind all parameters
        foreach ($params as $index => $value) {
            $this->db->bind($types[$index], $value);
        }
        
        $this->db->execute();
        return $this->db->getResults();
    }
    
    /**
     * Delete test
     */
    public function deleteTest($test_id, $user_id) {
        // Check ownership
        $test = $this->getTest($test_id);
        
        if (!$test || $test->user_id != $user_id) {
            if (!$this->auth->hasPermission('delete_all_tests')) {
                return ['success' => false, 'message' => 'You do not have permission to delete this test'];
            }
        }
        
        $this->db->beginTransaction();
        
        try {
            // Delete compliance events
            $this->db->prepare("DELETE FROM compliance_events WHERE test_id = ?");
            $this->db->bind('i', $test_id);
            $this->db->execute();
            
            // Delete generated reports
            $this->db->prepare("DELETE FROM generated_reports WHERE test_id = ?");
            $this->db->bind('i', $test_id);
            $this->db->execute();
            
            // Delete test
            $this->db->prepare("DELETE FROM assessment_tests WHERE test_id = ?");
            $this->db->bind('i', $test_id);
            $this->db->execute();
            
            $this->logTestAction($user_id, 'delete_test', $test_id);
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Test deleted successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => 'Error deleting test: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get test statistics for user/dashboard
     */
    public function getStatistics($user_id = null) {
        $where = $user_id ? "WHERE user_id = ?" : "";
        
        $this->db->prepare("SELECT 
            COUNT(*) as total_tests,
            AVG(predicted_co2) as avg_co2,
            MAX(predicted_co2) as max_co2,
            MIN(predicted_co2) as min_co2,
            STDDEV(predicted_co2) as stddev_co2
        FROM assessment_tests $where");
        
        if ($user_id) {
            $this->db->bind('i', $user_id);
        }
        
        $this->db->execute();
        return $this->db->getResult();
    }
    
    /**
     * Get risk distribution
     */
    public function getRiskDistribution($user_id = null) {
        $where = $user_id ? "WHERE user_id = ?" : "";
        
        $this->db->prepare("SELECT 
            risk_category,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM assessment_tests $where), 2) as percentage
        FROM assessment_tests
        $where
        GROUP BY risk_category");
        
        if ($user_id) {
            $this->db->bind('i', $user_id);
            $this->db->execute();
        } else {
            $this->db->execute();
        }
        
        return $this->db->getResults();
    }
    
    /**
     * Log test action to audit log
     */
    private function logTestAction($user_id, $action_type, $test_id, $old_values = null, $new_values = []) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $new_json = !empty($new_values) ? json_encode($new_values) : null;
        
        $this->db->prepare("INSERT INTO audit_logs (user_id, action_type, entity_type, entity_id, ip_address, user_agent, new_values) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $this->db->bind('i', $user_id);
        $this->db->bind('s', $action_type);
        $this->db->bind('s', 'test');
        $this->db->bind('i', $test_id);
        $this->db->bind('s', $ip_address);
        $this->db->bind('s', $user_agent);
        $this->db->bind('s', $new_json);
        
        return $this->db->execute();
    }
}

?>
