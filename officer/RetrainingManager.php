<?php
class RetrainingManager {
    private $pdo;
    private $tracking_file;
    private $THRESHOLD = 10;
    
    public function __construct($pdo, $tracking_file) {
        $this->pdo = $pdo;
        $this->tracking_file = $tracking_file;
    }
    
    public function checkAndRetrain() {
        try {
            // Get current task counts
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM tasks WHERE status IN ('completed', 'verified', 'failed')");
            $stmt->execute();
            $total = (int)$stmt->fetch()['total'];
            
            // Create tracking file if doesn't exist
            if (!file_exists($this->tracking_file)) {
                $data = ['total_task_count_at_retrain' => 0, 'last_retrain_timestamp' => date('Y-m-d H:i:s')];
                file_put_contents($this->tracking_file, json_encode($data));
                return ['needed' => false, 'reason' => 'First run', 'retrained' => false];
            }
            
            // Get last retrain data
            $last = json_decode(file_get_contents($this->tracking_file), true);
            $new_tasks = $total - ($last['total_task_count_at_retrain'] ?? 0);
            
            error_log("[RetrainingManager] Current total: $total, Last retrain: " . ($last['total_task_count_at_retrain'] ?? 0) . ", New tasks: $new_tasks");
            
            // Check if threshold reached
            if ($new_tasks >= $this->THRESHOLD) {
                error_log("[RetrainingManager] Threshold met! Triggering retrain...");
                
                $model_dir = dirname($this->tracking_file);
                $cmd = "cd $model_dir && \"C:\\Users\\hp\\AppData\\Local\\Programs\\Python\\Python313\\python.exe\" generate_extended_dataset.py && \"C:\\Users\\hp\\AppData\\Local\\Programs\\Python\\Python313\\python.exe\" train_model.py";
                $output = shell_exec($cmd . " 2>&1");
                
                error_log("[RetrainingManager] Retrain output: $output");
                
                // Update tracking file
                $data = ['total_task_count_at_retrain' => $total, 'last_retrain_timestamp' => date('Y-m-d H:i:s')];
                file_put_contents($this->tracking_file, json_encode($data));
                
                error_log("[RetrainingManager] ✅ Model retrained! New total: $total");
                return ['needed' => true, 'reason' => "Retrained after $new_tasks tasks", 'retrained' => true];
            }
            
            return ['needed' => false, 'reason' => "Only $new_tasks tasks (need 10)", 'retrained' => false];
        } catch (Exception $e) {
            error_log("[RetrainingManager] Error: " . $e->getMessage());
            return ['needed' => false, 'reason' => 'Error', 'retrained' => false];
        }
    }
}
?>