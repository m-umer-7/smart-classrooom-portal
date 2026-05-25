<?php

class QuizController {
    private $quizModel;
    private $classModel;

    public function __construct() {
        $this->quizModel = new QuizModel();
        $this->classModel = new ClassModel();
    }

    /**
     * Display quizzes for a class (Teacher view)
     */
    public function index($class_id = null) {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            header('Location: /quizzes/my');
            exit;
        }
        
        $data = [
            'page_title' => 'Manage Quizzes',
            'user' => $user,
            'class_id' => $class_id,
            'classes' => [],
            'quizzes' => []
        ];
        
        // Get classes
        if ($user['role'] === 'admin') {
            $data['classes'] = $this->classModel->getAllClasses();
        } else {
            $data['classes'] = $this->classModel->getTeacherClasses($user['id']);
        }
        
        if ($class_id) {
            // Verify ownership
            $class = $this->classModel->getClassById($class_id);
            if (!$class || ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id'])) {
                ActivityLog::log($user['id'], "Unauthorized quiz access for class $class_id", 'security');
                header('Location: /dashboard?error=unauthorized');
                exit;
            }
            
            $data['quizzes'] = $this->quizModel->getClassQuizzes($class_id);
            $data['current_class'] = $class;
        }
        
        return $data;
    }

    /**
     * Display available quizzes for students
     */
    public function myQuizzes() {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            header('Location: /quizzes');
            exit;
        }
        
        $classes = $this->classModel->getStudentClasses($user['id']);
        $all_quizzes = [];
        
        foreach ($classes as $class) {
            $quizzes = $this->quizModel->getClassQuizzes($class['id']);
            foreach ($quizzes as &$quiz) {
                $quiz['class_name'] = $class['class_name'];
                $quiz['is_active'] = $this->quizModel->isQuizActive($quiz['id']);
                $quiz['has_attempted'] = $this->quizModel->hasStudentAttempted($quiz['id'], $user['id']);
                
                if ($quiz['has_attempted']) {
                    $attempt = $this->quizModel->getStudentAttempt($quiz['id'], $user['id']);
                    $quiz['score'] = $attempt['score'];
                    $quiz['total_marks'] = $attempt['total_marks'];
                }
            }
            $all_quizzes = array_merge($all_quizzes, $quizzes);
        }
        
        $data = [
            'page_title' => 'My Quizzes',
            'user' => $user,
            'quizzes' => $all_quizzes
        ];
        
        return $data;
    }

    /**
     * AJAX: Create new quiz
     */
    public function create() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
        $title = Security::sanitize($_POST['title'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');
        $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT) ?? 30;
        $total_marks = filter_input(INPUT_POST, 'total_marks', FILTER_VALIDATE_INT) ?? 0;
        $start_time = filter_input(INPUT_POST, 'start_time') ?: null;
        $end_time = filter_input(INPUT_POST, 'end_time') ?: null;
        $randomize = isset($_POST['randomize']) ? 1 : 0;
        $show_results = isset($_POST['show_results']) ? 1 : 0;
        
        if (!$class_id || !$title) {
            echo json_encode(['success' => false, 'message' => 'Title and class are required']);
            exit;
        }
        
        // Verify class ownership
        $class = $this->classModel->getClassById($class_id);
        if (!$class || ($user['role'] !== 'admin' && $class['teacher_id'] != $user['id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $data = [
            'class_id' => $class_id,
            'title' => $title,
            'description' => $description,
            'duration_minutes' => $duration,
            'total_marks' => $total_marks,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'randomize_questions' => $randomize,
            'show_results' => $show_results,
            'created_by' => $user['id']
        ];
        
        if ($this->quizModel->createQuiz($data)) {
            $quiz_id = Database::getInstance()->lastInsertId();
            ActivityLog::log($user['id'], "Created quiz '$title' for class $class_id", 'quiz');
            echo json_encode(['success' => true, 'message' => 'Quiz created successfully', 'quiz_id' => $quiz_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating quiz']);
        }
    }

    /**
     * AJAX: Add question to quiz
     */
    public function addQuestion() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $quiz_id = filter_input(INPUT_POST, 'quiz_id', FILTER_VALIDATE_INT);
        $question = Security::sanitize($_POST['question'] ?? '');
        $type = $_POST['type'] ?? 'mcq';
        $option_a = Security::sanitize($_POST['option_a'] ?? '');
        $option_b = Security::sanitize($_POST['option_b'] ?? '');
        $option_c = Security::sanitize($_POST['option_c'] ?? '');
        $option_d = Security::sanitize($_POST['option_d'] ?? '');
        $correct_answer = $_POST['correct_answer'] ?? '';
        $marks = filter_input(INPUT_POST, 'marks', FILTER_VALIDATE_INT) ?? 1;
        
        if (!$quiz_id || !$question || !$correct_answer) {
            echo json_encode(['success' => false, 'message' => 'Question and correct answer are required']);
            exit;
        }
        
        // Verify ownership
        $quiz = $this->quizModel->getQuiz($quiz_id);
        if (!$quiz || ($user['role'] !== 'admin' && $quiz['teacher_id'] != $user['id'])) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $question_data = [
            'question' => $question,
            'type' => $type,
            'option_a' => $option_a,
            'option_b' => $option_b,
            'option_c' => $option_c,
            'option_d' => $option_d,
            'correct_answer' => $correct_answer,
            'marks' => $marks
        ];
        
        if ($this->quizModel->addQuestion($quiz_id, $question_data)) {
            echo json_encode(['success' => true, 'message' => 'Question added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding question']);
        }
    }

    /**
     * Display quiz attempt page for students
     */
    public function attempt($quiz_id) {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            header('Location: /quizzes');
            exit;
        }
        
        $quiz = $this->quizModel->getQuiz($quiz_id);
        
        if (!$quiz) {
            header('Location: /quizzes/my?error=not_found');
            exit;
        }
        
        // Check if already attempted
        if ($this->quizModel->hasStudentAttempted($quiz_id, $user['id'])) {
            header('Location: /quizzes/my?error=already_attempted');
            exit;
        }
        
        // Check if quiz is active
        if (!$this->quizModel->isQuizActive($quiz_id)) {
            header('Location: /quizzes/my?error=not_active');
            exit;
        }
        
        // Verify enrollment
        $class = $this->classModel->getClassById($quiz['class_id']);
        if (!$class || !$this->classModel->isEnrolled($user['id'], $class['id'])) {
            header('Location: /quizzes/my?error=unauthorized');
            exit;
        }
        
        $questions = $this->quizModel->getQuizQuestions($quiz_id, $quiz['randomize_questions']);
        
        $data = [
            'page_title' => 'Attempt Quiz: ' . $quiz['title'],
            'user' => $user,
            'quiz' => $quiz,
            'questions' => $questions
        ];
        
        return $data;
    }

    /**
     * AJAX: Submit quiz attempt
     */
    public function submitAttempt() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] !== 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $quiz_id = filter_input(INPUT_POST, 'quiz_id', FILTER_VALIDATE_INT);
        $answers = $_POST['answers'] ?? [];
        
        if (!$quiz_id || empty($answers)) {
            echo json_encode(['success' => false, 'message' => 'Invalid submission']);
            exit;
        }
        
        // Check if already attempted
        if ($this->quizModel->hasStudentAttempted($quiz_id, $user['id'])) {
            echo json_encode(['success' => false, 'message' => 'You have already attempted this quiz']);
            exit;
        }
        
        // Grade the quiz
        $result = $this->quizModel->gradeQuiz($quiz_id, $answers);
        
        if ($this->quizModel->submitQuizAttempt($quiz_id, $user['id'], $result['score'], $answers)) {
            ActivityLog::log($user['id'], "Completed quiz $quiz_id with score {$result['score']}/{$result['total_marks']}", 'quiz');
            echo json_encode([
                'success' => true, 
                'message' => 'Quiz submitted successfully',
                'score' => $result['score'],
                'total_marks' => $result['total_marks']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error submitting quiz']);
        }
    }

    /**
     * View quiz results/analytics (Teacher)
     */
    public function results($quiz_id) {
        Auth::requireLogin();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            header('Location: /quizzes/my');
            exit;
        }
        
        $quiz = $this->quizModel->getQuiz($quiz_id);
        
        if (!$quiz) {
            header('Location: /quizzes?error=not_found');
            exit;
        }
        
        // Verify ownership
        if ($user['role'] !== 'admin' && $quiz['teacher_id'] != $user['id']) {
            header('Location: /dashboard?error=unauthorized');
            exit;
        }
        
        $analytics = $this->quizModel->getQuizAnalytics($quiz_id);
        $leaderboard = $this->quizModel->getLeaderboard($quiz_id);
        
        $data = [
            'page_title' => 'Quiz Results: ' . $quiz['title'],
            'user' => $user,
            'quiz' => $quiz,
            'analytics' => $analytics,
            'leaderboard' => $leaderboard
        ];
        
        return $data;
    }

    /**
     * AJAX: Delete quiz
     */
    public function delete() {
        Auth::requireLogin();
        Security::verifyCSRF();
        
        $user = Auth::user();
        
        if ($user['role'] === 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            exit;
        }
        
        $quiz_id = filter_input(INPUT_POST, 'quiz_id', FILTER_VALIDATE_INT);
        
        if (!$quiz_id) {
            echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
            exit;
        }
        
        if (!$this->quizModel->canModifyQuiz($user['id'], $quiz_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        if ($this->quizModel->deleteQuiz($quiz_id, $user['role'] === 'admin')) {
            ActivityLog::log($user['id'], "Deleted quiz $quiz_id", 'quiz');
            echo json_encode(['success' => true, 'message' => 'Quiz deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cannot delete quiz with attempts']);
        }
    }
}
