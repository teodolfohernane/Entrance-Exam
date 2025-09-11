# Student Exam Submission Utilities

This folder contains clean utilities for handling student exam submissions.

## Files

- **ExamSubmissionHandler.php** - Main class for handling exam submissions
- **submit_exam_api.php** - REST API endpoint for exam submissions

## Usage

### ExamSubmissionHandler Class
```php
$submissionHandler = new ExamSubmissionHandler($pdo);

// Submit exam
$result = $submissionHandler->submitExam(
    $exam_id, 
    $student_id, 
    $answers, 
    $questions, 
    $completed_attempts, 
    $is_auto_submit
);
```

### API Endpoint
- **URL**: `submit_exam_api.php`
- **Method**: POST
- **Parameters**:
  - `exam_id` - ID of the exam
  - `answers` - Array of student answers
  - `auto_submit_exam` - Set to '1' for auto-submission

## Response Format
```json
{
    "success": true,
    "attempt_id": 123,
    "message": "Exam submitted successfully",
    "score": 8,
    "total_questions": 10,
    "percentage": 80.0
}
```
