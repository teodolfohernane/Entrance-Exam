# Exam Auto-Submit Utilities

This folder contains clean, organized utilities for handling exam auto-submission functionality.

## File Structure

```
exam_utils/
├── README.md                           # This documentation
├── ExamAutoSubmitter.php              # Main class for auto-submission logic
├── auto_submit_api.php                # REST API endpoint for admin operations
├── auto_submit_expired_exams.php      # Cron job script for background processing
└── ../student/exam_utils/
    ├── ExamSubmissionHandler.php      # Student exam submission handler
    └── submit_exam_api.php            # Student exam submission API
```

## Classes

### ExamAutoSubmitter
- **Purpose**: Handles automatic submission of expired exams
- **Methods**:
  - `findExpiredAttempts()` - Find exams that have exceeded time limit
  - `autoSubmitAttempt($attempt)` - Submit a single expired exam
  - `processExpiredExams()` - Process all expired exams
  - `getAutoSubmitStats()` - Get statistics about auto-submitted exams

### ExamSubmissionHandler
- **Purpose**: Handles both manual and automatic exam submissions
- **Methods**:
  - `submitExam()` - Submit exam with answers and scoring
  - `getAttemptStats()` - Get attempt statistics for a student

## API Endpoints

### Admin API (`auto_submit_api.php`)
- **GET**: Get auto-submit statistics
- **POST**: Process expired exams

### Student API (`submit_exam_api.php`)
- **POST**: Submit exam (manual or auto)

## Usage

### Cron Job Setup
```bash
# Run every minute to check for expired exams
* * * * * /usr/bin/php /path/to/page/admin/exam_utils/auto_submit_expired_exams.php
```

### Manual Processing
Use the "Check Expired Exams" button in the admin panel, which calls the clean API endpoint.

### Programmatic Usage
```php
// Admin side
$autoSubmitter = new ExamAutoSubmitter($pdo);
$result = $autoSubmitter->processExpiredExams();

// Student side
$submissionHandler = new ExamSubmissionHandler($pdo);
$result = $submissionHandler->submitExam($exam_id, $student_id, $answers, $questions, $attempts, $is_auto);
```

## Benefits of This Structure

1. **Separation of Concerns**: Each class has a single responsibility
2. **Reusability**: Classes can be used in multiple contexts
3. **Maintainability**: Easy to modify and extend functionality
4. **Testing**: Each component can be tested independently
5. **Clean APIs**: RESTful endpoints for different operations
6. **No Spaghetti Code**: Organized, modular structure

## Security

- All endpoints check user authentication
- SQL injection protection via prepared statements
- Proper error handling and logging
- Session validation for all operations
