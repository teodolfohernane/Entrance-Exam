<?php
/**
 * Exam Auto-Submitter Class
 * Handles automatic submission of expired exams
 */

class ExamAutoSubmitter {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Find all expired exam attempts
     */
    public function findExpiredAttempts() {
        $stmt = $this->pdo->prepare("
            SELECT ea.*, e.duration_minutes, e.title as exam_title
            FROM exam_attempts ea
            JOIN exams e ON ea.exam_id = e.id
            WHERE ea.status = 'in_progress' 
            AND ea.start_time IS NOT NULL
            AND TIMESTAMPDIFF(MINUTE, ea.start_time, NOW()) >= e.duration_minutes
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get exam questions for scoring
     */
    private function getExamQuestions($exam_id) {
        $stmt = $this->pdo->prepare("
            SELECT q.id, q.correct_answer
            FROM questions q
            JOIN exam_questions eq ON q.id = eq.question_id
            WHERE eq.exam_id = ?
            ORDER BY eq.question_order
        ");
        $stmt->execute([$exam_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get student answers for an attempt
     */
    private function getStudentAnswers($attempt_id) {
        $stmt = $this->pdo->prepare("
            SELECT question_id, answer
            FROM student_answers
            WHERE attempt_id = ?
        ");
        $stmt->execute([$attempt_id]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    /**
     * Calculate exam score
     */
    private function calculateScore($questions, $student_answers) {
        $correct_answers = 0;
        $total_questions = count($questions);
        $answered_questions = count($student_answers);
        
        // Calculate score - unanswered questions count as wrong
        foreach ($questions as $question) {
            if (isset($student_answers[$question['id']])) {
                // Student answered this question
                if ($student_answers[$question['id']] == $question['correct_answer']) {
                    $correct_answers++;
                }
            }
            // If student didn't answer, it counts as wrong (no need to increment correct_answers)
        }
        
        // Calculate percentage based on total questions (unanswered = wrong)
        $percentage = $total_questions > 0 ? ($correct_answers / $total_questions) * 100 : 0;
        
        return [
            'correct_answers' => $correct_answers,
            'total_questions' => $total_questions,
            'answered_questions' => $answered_questions,
            'percentage' => $percentage
        ];
    }
    
    /**
     * Auto-submit a single exam attempt
     */
    public function autoSubmitAttempt($attempt) {
        try {
            // Get questions and answers
            $questions = $this->getExamQuestions($attempt['exam_id']);
            $student_answers = $this->getStudentAnswers($attempt['id']);
            
            // Calculate score
            $score_data = $this->calculateScore($questions, $student_answers);
            
            // Update the attempt record
            $stmt = $this->pdo->prepare("
                UPDATE exam_attempts 
                SET status = 'completed', 
                    end_time = NOW(), 
                    score = ?, 
                    total_questions = ?, 
                    percentage = ?,
                    is_auto_submitted = 1,
                    answered_questions = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $score_data['correct_answers'],
                $score_data['total_questions'],
                $score_data['percentage'],
                $score_data['answered_questions'],
                $attempt['id']
            ]);
            
            return [
                'success' => true,
                'attempt_id' => $attempt['id'],
                'exam_title' => $attempt['exam_title'],
                'student_id' => $attempt['student_id'],
                'score' => $score_data
            ];
            
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'attempt_id' => $attempt['id']
            ];
        }
    }
    
    /**
     * Process all expired exam attempts
     */
    public function processExpiredExams() {
        $expired_attempts = $this->findExpiredAttempts();
        $results = [];
        $success_count = 0;
        $error_count = 0;
        
        foreach ($expired_attempts as $attempt) {
            $result = $this->autoSubmitAttempt($attempt);
            $results[] = $result;
            
            if ($result['success']) {
                $success_count++;
                // Log successful auto-submission
                error_log("Auto-submitted expired exam attempt ID: {$attempt['id']} for exam: {$attempt['exam_title']} (Student ID: {$attempt['student_id']})");
            } else {
                $error_count++;
                // Log error
                error_log("Error auto-submitting exam attempt ID: {$attempt['id']} - {$result['error']}");
            }
        }
        
        return [
            'total_found' => count($expired_attempts),
            'success_count' => $success_count,
            'error_count' => $error_count,
            'results' => $results
        ];
    }
    
    /**
     * Get statistics about auto-submitted exams
     */
    public function getAutoSubmitStats() {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total_auto_submitted,
                AVG(percentage) as avg_score,
                MIN(percentage) as min_score,
                MAX(percentage) as max_score
            FROM exam_attempts 
            WHERE is_auto_submitted = 1
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
