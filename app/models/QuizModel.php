<?php

class QuizModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new quiz
     */
    public function createQuiz($data) {
        $sql = "INSERT INTO quizzes (class_id, title, description, duration_minutes, total_marks, start_time, end_time, randomize_questions, show_results, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['class_id'],
            $data['title'],
            $data['description'] ?? null,
            $data['duration_minutes'],
            $data['total_marks'] ?? 0,
            $data['start_time'] ?? null,
            $data['end_time'] ?? null,
            $data['randomize_questions'] ?? 0,
            $data['show_results'] ?? 1,
            $data['created_by']
        ]);
    }

    /**
     * Get quiz by ID with class ownership verification
     */
    public function getQuiz($id) {
        $sql = "SELECT q.*, c.class_name, c.teacher_id, u.name as teacher_name 
                FROM quizzes q
                INNER JOIN classes c ON q.class_id = c.id
                LEFT JOIN users u ON c.teacher_id = u.id
                WHERE q.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all quizzes for a class
     */
    public function getClassQuizzes($class_id) {
        $sql = "SELECT q.*, 
                COUNT(qa.id) as attempt_count,
                AVG(qa.score) as average_score
                FROM quizzes q
                LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id
                WHERE q.class_id = ?
                GROUP BY q.id
                ORDER BY q.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$class_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add a question to a quiz
     */
    public function addQuestion($quiz_id, $question_data) {
        $sql = "INSERT INTO quiz_questions (quiz_id, question, question_type, option_a, option_b, option_c, option_d, correct_answer, marks) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $quiz_id,
            $question_data['question'],
            $question_data['type'], // 'mcq', 'true_false', 'short_answer'
            $question_data['option_a'] ?? null,
            $question_data['option_b'] ?? null,
            $question_data['option_c'] ?? null,
            $question_data['option_d'] ?? null,
            $question_data['correct_answer'],
            $question_data['marks'] ?? 1
        ]);
    }

    /**
     * Get all questions for a quiz
     */
    public function getQuizQuestions($quiz_id, $randomize = false) {
        $order = $randomize ? "ORDER BY RAND()" : "ORDER BY id ASC";
        
        $sql = "SELECT id, question, question_type, option_a, option_b, option_c, option_d, marks 
                FROM quiz_questions 
                WHERE quiz_id = ? $order";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get single question (without correct answer for students)
     */
    public function getQuestionForStudent($question_id) {
        $sql = "SELECT id, quiz_id, question, question_type, option_a, option_b, option_c, option_d, marks 
                FROM quiz_questions 
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$question_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if quiz is currently active
     */
    public function isQuizActive($quiz_id) {
        $sql = "SELECT start_time, end_time, duration_minutes FROM quizzes WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id]);
        $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$quiz) {
            return false;
        }
        
        $now = new DateTime();
        
        // Check if within start and end time
        if ($quiz['start_time']) {
            $start = new DateTime($quiz['start_time']);
            if ($now < $start) {
                return false; // Not started yet
            }
        }
        
        if ($quiz['end_time']) {
            $end = new DateTime($quiz['end_time']);
            if ($now > $end) {
                return false; // Ended
            }
        }
        
        return true;
    }

    /**
     * Check if student has already attempted the quiz
     */
    public function hasStudentAttempted($quiz_id, $student_id) {
        $sql = "SELECT id FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id, $student_id]);
        return $stmt->fetch() !== false;
    }

    /**
     * Submit quiz attempt
     */
    public function submitQuizAttempt($quiz_id, $student_id, $score, $answers) {
        $this->db->beginTransaction();
        try {
            // Insert attempt
            $sql = "INSERT INTO quiz_attempts (quiz_id, student_id, score, answers, submitted_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$quiz_id, $student_id, $score, json_encode($answers)]);
            $attempt_id = $this->db->lastInsertId();
            
            $this->db->commit();
            return $attempt_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Auto-grade quiz based on answers
     */
    public function gradeQuiz($quiz_id, $student_answers) {
        $questions = $this->getQuizQuestions($quiz_id);
        $score = 0;
        $total_marks = 0;
        
        foreach ($questions as $question) {
            $total_marks += $question['marks'];
            $question_id = $question['id'];
            
            if (isset($student_answers[$question_id])) {
                $student_answer = $student_answers[$question_id];
                $correct_answer = $question['correct_answer'];
                
                if ($student_answer == $correct_answer) {
                    $score += $question['marks'];
                }
            }
        }
        
        return ['score' => $score, 'total_marks' => $total_marks];
    }

    /**
     * Get student's quiz attempt
     */
    public function getStudentAttempt($quiz_id, $student_id) {
        $sql = "SELECT qa.*, q.title, q.total_marks, q.show_results 
                FROM quiz_attempts qa
                INNER JOIN quizzes q ON qa.quiz_id = q.id
                WHERE qa.quiz_id = ? AND qa.student_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id, $student_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get quiz analytics for teacher
     */
    public function getQuizAnalytics($quiz_id) {
        $sql = "SELECT 
                COUNT(qa.id) as total_attempts,
                AVG(qa.score) as average_score,
                MAX(qa.score) as highest_score,
                MIN(qa.score) as lowest_score,
                q.total_marks
                FROM quiz_attempts qa
                INNER JOIN quizzes q ON qa.quiz_id = q.id
                WHERE qa.quiz_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verify teacher owns the quiz's class
     */
    public function canModifyQuiz($teacher_id, $quiz_id) {
        $sql = "SELECT q.id FROM quizzes q
                INNER JOIN classes c ON q.class_id = c.id
                WHERE q.id = ? AND c.teacher_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id, $teacher_id]);
        return $stmt->fetch() !== false;
    }

    /**
     * Delete quiz
     */
    public function deleteQuiz($quiz_id, $is_admin = false) {
        if (!$is_admin) {
            // Check for attempts
            $checkSql = "SELECT COUNT(*) as count FROM quiz_attempts WHERE quiz_id = ?";
            $checkStmt = $this->db->prepare($checkSql);
            $checkStmt->execute([$quiz_id]);
            $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                return false; // Cannot delete with attempts
            }
        }
        
        // Delete questions first
        $deleteQuestionsSql = "DELETE FROM quiz_questions WHERE quiz_id = ?";
        $stmt = $this->db->prepare($deleteQuestionsSql);
        $stmt->execute([$quiz_id]);
        
        // Delete quiz
        $sql = "DELETE FROM quizzes WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$quiz_id]);
    }

    /**
     * Get leaderboard for a quiz
     */
    public function getLeaderboard($quiz_id, $limit = 10) {
        $sql = "SELECT qa.score, u.name, u.email, qa.submitted_at 
                FROM quiz_attempts qa
                INNER JOIN users u ON qa.student_id = u.id
                WHERE qa.quiz_id = ?
                ORDER BY qa.score DESC, qa.submitted_at ASC
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$quiz_id, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
