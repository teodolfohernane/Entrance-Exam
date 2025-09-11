<?php
/**
 * Exam Submission Handler Class
 * Handles both manual and automatic exam submissions
 */

class ExamSubmissionHandler {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Submit exam with answers
     */
    public function submitExam($exam_id, $student_id, $answers, $questions, $completed_attempts, $is_auto_submit = false) {
        $correct_answers = 0;
        $total_questions = count($questions);
        
        // Calculate score
        foreach ($answers as $question_index => $student_answer) {
            if (isset($questions[$question_index]) && $questions[$question_index]['correct'] == $student_answer) {
                $correct_answers++;
            }
        }
        
        $percentage = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;
        
        try {
            // Get attempt number
            $attempt_number = $completed_attempts + 1;
            
            // Create new attempt record
            $create_stmt = $this->pdo->prepare("
                INSERT INTO exam_attempts (exam_id, student_id, attempt_number, start_time, end_time, score, total_questions, percentage, status, is_auto_submitted) 
                VALUES (?, ?, ?, NOW(), NOW(), ?, ?, ?, 'completed', ?)
            ");
            $create_stmt->execute([$exam_id, $student_id, $attempt_number, $correct_answers, $total_questions, $percentage, $is_auto_submit ? 1 : 0]);
            
            $attempt_id = $this->pdo->lastInsertId();
            
            // Save individual answers
            foreach ($answers as $question_index => $student_answer) {
                $question_id = $questions[$question_index]['id'];
                $is_correct = isset($questions[$question_index]) && $questions[$question_index]['correct'] == $student_answer;
                $answer_stmt = $this->pdo->prepare("
                    INSERT INTO student_answers (attempt_id, question_id, answer, is_correct) 
                    VALUES (?, ?, ?, ?)
                ");
                $answer_stmt->execute([$attempt_id, $question_id, $student_answer, $is_correct]);
            }
            
            return [
                'success' => true,
                'attempt_id' => $attempt_id,
                'score' => $correct_answers,
                'total_questions' => $total_questions,
                'percentage' => $percentage,
                'is_auto_submit' => $is_auto_submit
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => "Error submitting exam: " . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get exam attempt statistics
     */
    public function getAttemptStats($student_id, $exam_id = null) {
        $sql = "SELECT COUNT(*) as total_attempts FROM exam_attempts WHERE student_id = ?";
        $params = [$student_id];
        
        if ($exam_id) {
            $sql .= " AND exam_id = ?";
            $params[] = $exam_id;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
