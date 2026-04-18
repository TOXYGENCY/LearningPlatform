<?php
class TestsController
{
    private $database;

    public function __construct($database)
    {
        $this->database = $database;
        // $this->conn = $this->database->GetConnection(); 
    }

    private function _json($content)
    {
        echo json_encode($content, JSON_UNESCAPED_UNICODE, JSON_UNESCAPED_SLASHES);
    }

    public function CreateTest($testData)
    {
        $this->_CreateTest($testData);
        $this->_json(content: ['message' => "Тест '{$testData['title']}' добавлен."]);
    }

    private function _CreateTest($testData)
    {
        // Создаем сам тест и получаем его ID через RETURNING
        $stmt = $this->database->Execute("INSERT INTO tests (title) VALUES (?) RETURNING id", [$testData['title']]);
        $testId = $stmt->fetchColumn(); // Получаем ID
        // Связываем тест с блоком
        $this->database->Execute("INSERT INTO test_blocks (test_id, block_id) VALUES (?, ?)", [$testId, $testData['blockId']]);


        // Если у теста есть вопросы
        if (isset($testData['questions']) && !empty($testData['questions'])) {
            foreach ($testData['questions'] as $question) {
                // Создаем вопрос и получаем его ID через RETURNING
                $stmt = $this->database->Execute("INSERT INTO questions (text) VALUES (?) RETURNING id", [$question['text']]);
                $questionId = $stmt->fetchColumn(); // Получаем ID

                // Связываем вопрос с тестом через таблицу questions_tests
                $this->database->Execute("INSERT INTO questions_tests (question_id, test_id) VALUES (?, ?)", [
                    $questionId,
                    $testId
                ]);

                // Добавляем ответы и связываем с вопросом
                foreach ($question['answers'] as $answer) {
                    // Приводим значение isCorrect к булевому типу в любом случае (потому что PHP читает его как строку почему-то)
                    $isCorrect = filter_var($answer['isCorrect'], FILTER_VALIDATE_BOOLEAN);
                    // Создаем ответ и получаем его ID через RETURNING
                    $stmt = $this->database->Execute("INSERT INTO answers (text) VALUES (?) RETURNING id", [$answer['text']]);
                    $answerId = $stmt->fetchColumn(); // Получаем ID

                    // Добавляем связь вопрос-ответ
                    $this->database->Execute("INSERT INTO questions_answers (question_id, answer_id, is_correct) VALUES (?, ?, ?)", [
                        $questionId,
                        $answerId,
                        $isCorrect ? 1 : 0
                    ]);
                }
            }
        }
    }

    public function GetTestById($id)
    {
        $test = $this->database->Execute("SELECT * FROM tests WHERE id = ?", [$id])->fetch(PDO::FETCH_ASSOC);
        $this->_json($test);
    }


    public function GetQuestionsByTestId($id)
    {
        $query = "SELECT questions.* 
          FROM questions 
          INNER JOIN questions_tests ON questions_tests.question_id = questions.id 
          WHERE questions_tests.test_id = ? 
          ORDER BY questions.created_at ASC";
        $questions = $this->database->Execute($query, [$id])->fetchAll(PDO::FETCH_ASSOC);
        $this->_json($questions);
    }

    private function _SaveAnswers($user_id, $chosenAnswers)
    {
        foreach ($chosenAnswers as $answer) {
            $questionId = $answer['questionId'];
            $chosenAnswerId = $answer['answerId'];
            $this->database->Execute
            (
                "INSERT INTO user_answers (user_id, test_question_id, chosen_answer_id) VALUES (?, ?, ?)",
                [$user_id, $questionId, $chosenAnswerId]
            );
        }
    }

    public function SubmitTestAnswers($user_id, $answers)
    {
        $results = [];
        $this->_SaveAnswers($user_id, $answers);

        $questionIds = [];
        foreach ($answers as $answer) {
            if (isset($answer['questionId'])) {
                $questionIds[] = $answer['questionId'];
            }
        }
        $questionIds = array_values(array_unique($questionIds));

        $correctByQuestion = [];
        if (!empty($questionIds)) {
            $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
            $query = "
            SELECT questions_answers.question_id AS question_id, answers.id AS correct_answer_id
            FROM questions_answers
            INNER JOIN answers ON questions_answers.answer_id = answers.id
            WHERE questions_answers.question_id IN ($placeholders) AND questions_answers.is_correct = TRUE";
            $rows = $this->database->Execute($query, $questionIds)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $qid = (string) $row['question_id'];
                $correctByQuestion[$qid] = $row['correct_answer_id'];
            }
        }

        foreach ($answers as $answer) {
            $questionId = $answer['questionId'];
            $chosenAnswerId = $answer['answerId'];
            $qKey = (string) $questionId;
            $correctAnswerId = $correctByQuestion[$qKey] ?? null;

            if ($correctAnswerId !== null) {
                $isCorrect = ((string) $chosenAnswerId === (string) $correctAnswerId);
                $results[] = [
                    'questionId' => $questionId,
                    'correctAnswerId' => $correctAnswerId,
                    'userAnswerId' => $chosenAnswerId,
                    'isCorrect' => $isCorrect
                ];
            } else {
                $results[] = [
                    'questionId' => $questionId,
                    'correctAnswerId' => null,
                    'userAnswerId' => $chosenAnswerId,
                    'isCorrect' => false
                ];
            }
        }
        $this->_json($results);
    }

    public function GetBlocksByTestId($test_id)
    {
        $block = $this->database->Execute('SELECT * FROM blocks WHERE id IN (SELECT block_id FROM test_blocks WHERE test_id = ?)', [$test_id])->fetch(PDO::FETCH_ASSOC);
        $this->_json($block);
    }



    public function GetAllTests()
    {
        $tests = $this->database->Execute("SELECT * FROM tests")->fetchAll(PDO::FETCH_ASSOC);
        $this->_json($tests);
    }

    public function UpdateTest($test_id, $testData)
    {
        $this->_DeleteTest($test_id);
        $this->_CreateTest($testData);
        $this->_json(['message' => "Тест '{$testData['title']}' заменен."]);

    }

    public function _DeleteTest($id)
    {
        // Удаляем связи между вопросами и тестом
        $this->database->Execute("DELETE FROM questions_tests WHERE test_id = ?", [$id]);

        // Удаляем связи с блоками
        $this->database->Execute("DELETE FROM test_blocks WHERE test_id = ?", [$id]);

        // Удаляем все вопросы и ответы, связанные с тестом
        $this->database->Execute("DELETE FROM questions_answers WHERE question_id IN (SELECT question_id FROM questions_tests WHERE test_id = ?)", [$id]);
        $this->database->Execute("DELETE FROM answers WHERE id IN (SELECT answer_id FROM questions_answers WHERE question_id IN (SELECT question_id FROM questions_tests WHERE test_id = ?))", [$id]);
        $this->database->Execute("DELETE FROM questions WHERE id IN (SELECT question_id FROM questions_tests WHERE test_id = ?)", [$id]);

        // Удаляем сам тест
        $this->database->Execute("DELETE FROM tests WHERE id = ?", [$id]);

    }
    public function DeleteTestById($id)
    {
        $this->_DeleteTest($id);
        $this->_json(['message' => "Тест с ID: $id удален."]);
    }

    // NEW METHOD: Get Test Results for a Specific User
    public function getUserTestResults($userId)
    {
        // This query joins user_answers with tests, questions_tests, questions_answers, and users
        // It groups by test and user to count total questions and correct answers for each test taken by the user.
        $query = "
            SELECT
                t.id AS testId,
                t.title AS testTitle,
                u.id AS userId,
                u.name AS userName,
                -- Subquery to count total questions for THIS test (t.id)
                (SELECT COUNT(*) FROM questions_tests qt_sub WHERE qt_sub.test_id = t.id) AS totalQuestions,
                -- Count correct answers: Check if the user's chosen answer (ua.chosen_answer_id)
                -- matches the correct answer ID found via the LEFT JOIN to questions_answers (correct_qa.answer_id)
                SUM(CASE WHEN ua.chosen_answer_id = correct_qa.answer_id THEN 1 ELSE 0 END) AS correctAnswers
            FROM
                user_answers ua
            JOIN
                questions q ON ua.test_question_id = q.id
            JOIN
                questions_tests qt ON q.id = qt.question_id -- Link user_answer's question to a test (needed for joining to tests)
            JOIN
                tests t ON qt.test_id = t.id -- Get test info for the test associated with the user's answer
            JOIN
                users u ON ua.user_id = u.id -- Get user info
            LEFT JOIN -- Find the correct answer ID for the question associated with the user's answer
                questions_answers correct_qa ON q.id = correct_qa.question_id AND correct_qa.is_correct = TRUE
            WHERE
                ua.user_id = ? -- Filter by the specific user
            GROUP BY
                t.id, t.title, u.id, u.name -- Group results per test per user
            ORDER BY
                t.created_at DESC, u.name ASC; -- Order for readability
        ";

        $results = $this->database->Execute($query, [$userId])->fetchAll(PDO::FETCH_ASSOC);

        // Corrected loop: Access lowercase keys returned by PDO, cast, and optionally rename
        $processedResults = [];
        foreach ($results as $row) {
            $processedRow = [
                // Access lowercase keys returned by PDO and cast
                'testId' => $row['testid'],
                'testTitle' => $row['testtitle'],
                'userId' => $row['userid'],
                'userName' => $row['username'],
                'totalQuestions' => (int) $row['totalquestions'], // Use lowercase key here
                'correctAnswers' => (int) $row['correctanswers']  // Use lowercase key here
            ];
            $processedResults[] = $processedRow;
        }
        
        $this->_json($processedResults); // Encode the processed results
    }

    // NEW METHOD: Get All Test Results for All Users
    public function getAllTestResults()
    {
        // Similar query to the user-specific one, but without the WHERE clause
        // It groups by test and user to count results for every user on every test they took.
        $query = "
            SELECT
    t.id AS testId,
    t.title AS testTitle,
    u.id AS userId,
    u.name AS userName,
    -- CORRECTED: Use a subquery to count total questions linked to this test (t.id)
    (SELECT COUNT(*) FROM questions_tests qt_sub WHERE qt_sub.test_id = t.id) AS totalQuestions,
    -- This part was already correct: Count answers where the user's chosen answer (ua.chosen_answer_id)
    -- matches the correct answer found via the LEFT JOIN (correct_qa.answer_id)
    SUM(CASE WHEN ua.chosen_answer_id = correct_qa.answer_id THEN 1 ELSE 0 END) AS correctAnswers
FROM
    user_answers ua
JOIN
    questions q ON ua.test_question_id = q.id
JOIN
    questions_tests qt ON q.id = qt.question_id -- Link user answer's question back to a test (necessary for joining to the 'tests' table)
JOIN
    tests t ON qt.test_id = t.id -- Get test info for the test associated with the user's answer
JOIN
    users u ON ua.user_id = u.id -- Get user info
LEFT JOIN -- Find the correct answer ID for the question associated with the user's answer
    questions_answers correct_qa ON q.id = correct_qa.question_id AND correct_qa.is_correct = TRUE
-- Add WHERE clause here if filtering by a specific user (for getUserTestResults)
-- WHERE ua.user_id = ?
GROUP BY
    t.id, t.title, u.id, u.name -- Group results per test per user
ORDER BY
    t.created_at DESC, u.name ASC; -- Order for readability
        ";

        $results = $this->database->Execute($query)->fetchAll(PDO::FETCH_ASSOC);

        // Corrected loop: Access lowercase keys returned by PDO, cast, and optionally rename
        $processedResults = [];
        foreach ($results as $row) {
            $processedRow = [
                // Access lowercase keys returned by PDO and cast
                'testId' => $row['testid'],
                'testTitle' => $row['testtitle'],
                'userId' => $row['userid'],
                'userName' => $row['username'],
                'totalQuestions' => (int) $row['totalquestions'], // Use lowercase key here
                'correctAnswers' => (int) $row['correctanswers']  // Use lowercase key here
            ];
            $processedResults[] = $processedRow;
        }

        $this->_json($processedResults); // Encode the processed results
    }
}
