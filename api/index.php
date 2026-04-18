<?php
// Это главный контроллер, который распределяет запросы в специализированные контроллеры


require_once 'headers.php';
require_once 'database.php';

// Создаем экземпляр класса Database
$database = new Database();
// $db_conn = $database->GetConnection(); // Получаем соединение

// Подключаем необходимые файлы контроллеров
require_once 'controllers/users-controller.php';
require_once 'controllers/chapters-controller.php';
require_once 'controllers/blocks-controller.php';
require_once 'controllers/paragraphs-controller.php';
require_once 'controllers/tests-controller.php';
require_once 'controllers/questions-controller.php';
require_once 'controllers/answers-controller.php';
// require_once 'controllers/questions-answers-controller.php';

$users_controller = new UsersController($database);
$chapters_controller = new ChaptersController($database);
$blocks_controller = new BlocksController($database);
$paragraphs_controller = new ParagraphsController($database);
$tests_controller = new TestsController($database);
$questions_controller = new QuestionsController($database);
$answers_controller = new AnswersController($database);
// $questions_answers_controller = new QuestionsAnswersController($database);


// Получаем текущий URL (без query string — иначе сегменты вида answers?include_correct=1 ломают маршрутизацию)
$requestUri = $_SERVER['REQUEST_URI'];
$path = parse_url($requestUri, PHP_URL_PATH);
if ($path === null || $path === '') {
  $path = '/';
}
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Убираем начальный / и разбиваем URL на части
$requestUri = trim($path, '/');
$uriParts = explode('/', $requestUri);

function _json($content)
{
  echo json_encode($content, JSON_UNESCAPED_UNICODE, JSON_UNESCAPED_SLASHES);
}

// Маршрутизация
if ($uriParts[0] === 'api' && $uriParts[1] === 'users') {
  $controller = $users_controller; // Primary controller for /api/users
  $testsController = $tests_controller; // Need access to tests controller for test results

  switch ($requestMethod) {
    case 'GET':
      // Route: api/users/{id}/test-results
      if (isset($uriParts[3]) && $uriParts[3] === 'test-results') {
        if (isset($uriParts[2])) { // Check if user ID is provided
          $testsController->getUserTestResults($uriParts[2]); // Call TestsController method
          return;
        } else {
          http_response_code(400); // Bad Request
          _json(['error' => 'User ID is required for test results.']);
          return;
        }
      }
      // Route: api/users/email/{email}
      if (isset($uriParts[2]) && $uriParts[2] == "email" && isset($uriParts[3])) {
        $controller->GetUserByEmail($uriParts[3]);
        return;
      }
      // Route: api/users/{id}
      if (isset($uriParts[2])) {
        $controller->GetUserById($uriParts[2]);
        return;
      }
      // Route: api/users (GetAllUsers)
      else {
        $controller->GetAllUsers();
        return;
      }
      break;
    case 'POST':
      // Route: api/users/auth
      if (isset($uriParts[2]) && $uriParts[2] === 'auth') {
        $credentials = json_decode(file_get_contents('php://input'));
        $controller->Authenticate((array) $credentials);
        return;
      }
      // Route: api/users/register
      if (isset($uriParts[2]) && $uriParts[2] === 'register') {
        $credentials = json_decode(file_get_contents('php://input'));
        $controller->CreateUser((array) $credentials);
        return;
      }
      // api/users (Assuming no general POST to /api/users)
      http_response_code(405); // Method Not Allowed for /api/users POST without action
      return;
      break;
    case 'PUT':
      // Route: api/users/{id}
      if (isset($uriParts[2])) {
        $controller->UpdateUser($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - User ID missing for PUT
      _json(['error' => 'User ID is required to update a user.']);
      return;
      break;
    case 'DELETE':
      // Route: api/users/{id}
      if (isset($uriParts[2])) {
        $controller->DeleteUser($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - User ID missing for DELETE
      _json(['error' => 'User ID is required to delete a user.']);
      return;
      break;
    default:
      http_response_code(405); // Метод не разрешен
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'chapters') {
  $controller = $chapters_controller;
  $controller_blocks = $blocks_controller; // Is this needed here? Or is it just access to $blocks_controller? Let's use $blocks_controller
  switch ($requestMethod) {
    case 'GET':
      if (isset($uriParts[4])) {     // api/chapters/title/{title}
        $controller->GetChapterByTitle($uriParts[4]);
        return;
      } elseif (isset($uriParts[2]) && $uriParts[3] == "blocks") { // api/chapters/{id}/blocks
        $controller->GetBlocksByChapterId($uriParts[2]);
        return;
      } elseif (isset($uriParts[2])) {     // api/chapters/{id}
        $controller->GetChapterById($uriParts[2]);
        return;
      } else { // api/chapters
        $controller->GetAllChapters();
        return;
      }
      break;
    case 'POST':
      $titleData = json_decode(file_get_contents('php://input'), true);
      $controller->CreateChapter($titleData['title']);
      return;
      break;
    case 'PUT':
      if (isset($uriParts[2])) {
        $titleData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateChapter($titleData['title'], $uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Chapter ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteChapter($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Chapter ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405); // Метод не разрешен
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'blocks') {
  $controller = $blocks_controller;
  switch ($requestMethod) {
    case 'GET':
      if (isset($uriParts[4])) {     // api/blocks/title/{title}
        $controller->GetBlockByTitle($uriParts[4]);
        return;
      } elseif (isset($uriParts[2]) && $uriParts[3] == "paragraphs") { // api/blocks/${id}/paragraphs
        $controller->GetParagraphsByBlockId($uriParts[2]);
        return;
      } elseif (isset($uriParts[2]) && $uriParts[3] == "tests") { // api/blocks/${id}/tests
        $controller->GetTestsByBlockId($uriParts[2]);
        return;
      } elseif (isset($uriParts[2])) {     // api/blocks/{id} or api/blocks/{id}/chapter
        if (isset($uriParts[3]) && $uriParts[3] == "chapter") {
          $controller->GetChapterByBlockId($uriParts[2]);
          return;
        } elseif (isset($uriParts[3]) && $uriParts[3] == "test") { // api/blocks/${id}/test (Looks like duplicate of tests route above?)
          // This looks like a duplicate based on the string, maybe remove or clarify
          $controller->GetTestsByBlockId($uriParts[2]); // Assuming this is the intended call
          return;
        } else { // api/blocks/{id}
          $controller->GetBlockById($uriParts[2]);
          return;
        }
      } else { // api/blocks
        $controller->GetAllBlocks();
        return;
      }
      break;
    case 'POST':
      $blockData = json_decode(file_get_contents('php://input'), true);
      $controller->CreateBlock($blockData['Block'], $blockData['chapter_id']);
      return;
      break;
    case 'PUT':
      if (isset($uriParts[2])) {
        $blockData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateBlock($blockData['Block'], $blockData['chapter_id']);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Block ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteBlock($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Block ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405);
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'paragraphs') {
  $controller = $paragraphs_controller;
  switch ($requestMethod) {
    case 'GET':
      if (isset($uriParts[2]) && $uriParts[2] == "title") {     // api/paragraphs/title/{title}
        $controller->GetParagraphByTitle($uriParts[3]);
        return;
      } elseif (isset($uriParts[2])) {     // api/paragraphs/{id} or api/paragraphs/{id}/block
        if (isset($uriParts[3]) && $uriParts[3] == "block") { // api/paragraphs/{id}/block
          $controller->GetLinkedBlock($uriParts[2]);
          return;
        } else { // api/paragraphs/{id}
          $controller->GetParagraphById($uriParts[2]);
          return;
        }
      } else { // api/paragraphs
        $controller->GetAllParagraphs();
        return;
      }
      break;
    case 'POST':
      $paragraphData = json_decode(file_get_contents('php://input'), true);
      $controller->CreateParagraph($paragraphData['Paragraph'], $paragraphData['block_id']);
      return;
      break;
    case 'PUT':
      if (isset($uriParts[2])) {
        $paragraphData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateParagraph($paragraphData['Paragraph'], $paragraphData['block_id']);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Paragraph ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteParagraph($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Paragraph ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405);
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'tests') {
  $controller = $tests_controller; // Primary controller for /api/tests
  switch ($requestMethod) {
    case 'GET':
      // Route: api/tests/results (All results for all users)
      if (isset($uriParts[2]) && $uriParts[2] === 'results' && !isset($uriParts[3])) { // Ensure it's exactly /results
        $controller->getAllTestResults();
        return;
      }
      // Route: api/tests/${id}/questions
      if (isset($uriParts[3]) && $uriParts[3] == "questions") {
        $controller->GetQuestionsByTestId($uriParts[2]);
        return;
      }
      // Route: api/tests/${id}/blocks
      elseif (isset($uriParts[3]) && $uriParts[3] == "blocks") {
        $controller->GetBlocksByTestId($uriParts[2]);
        return;
      }
      // Route: api/tests/{id}
      else { // This covers api/tests/{id} after checking for /questions and /blocks
        if (isset($uriParts[2])) {
          $controller->GetTestById($uriParts[2]);
          return;
        }
        // Route: api/tests (GetAllTests)
        else {
          $controller->GetAllTests();
          return;
        }
      }
      break;
    case 'POST':
      if (isset($uriParts[3]) && $uriParts[3] === 'submit' && isset($uriParts[4])) { // api/tests/{test_id}/submit/{user_id}
        $answersData = json_decode(file_get_contents('php://input'), true); // Renamed variable for clarity
        $controller->SubmitTestAnswers($uriParts[4], $answersData); // Passing user_id and answers data
        return;
      } else { // api/tests (CreateTest) - Assuming no general POST to /tests/{id}
        $testData = json_decode(file_get_contents('php://input'), true);
        $controller->CreateTest($testData);
        return;
      }
      break;
    case 'PUT':
      if (isset($uriParts[2])) { // api/tests/{id}
        $testData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateTest($uriParts[2], $testData);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Test ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) { // api/tests/{id}
        $controller->DeleteTestById($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Test ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405);
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'questions') {
  $controller = $questions_controller;
  switch ($requestMethod) {
    case 'GET':
      if (isset($uriParts[2]) && $uriParts[3] == "answers") {     // api/questions/{id}/answers
        $controller->GetAnswersByQuestionId($uriParts[2]);
        return;
      } elseif (isset($uriParts[2])) { // api/questions/{id}
        $controller->GetQuestionById($uriParts[2]);
        return;
      } else { // api/questions
        $controller->GetAllQuestions();
        return;
      }
      break;
    case 'POST':
      $questionData = json_decode(file_get_contents('php://input'), true);
      $controller->CreateQuestion($questionData['text']);
      return;
      break;
    case 'PUT':
      if (isset($uriParts[2])) {
        $questionData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateQuestion($uriParts[2], $questionData['text']);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Question ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteQuestion($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Question ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405);
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'answers') {
  $controller = $answers_controller;
  switch ($requestMethod) {
    case 'GET':
      if (isset($uriParts[2]) && $uriParts[3] == "iscorrect") { // answers/${id}/iscorrect
        $controller->GetIsCorrectByAnswerId($uriParts[2]);
        return;
      } elseif (isset($uriParts[2])) {     // api/answers/{id}
        $controller->GetAnswerById($uriParts[2]);
        return;
      } else { // api/answers
        $controller->GetAllAnswers();
        return;
      }
      break;
    case 'POST':
      $answerData = json_decode(file_get_contents('php://input'), true);
      $controller->CreateAnswer($answerData['text']);
      return;
      break;
    case 'PUT':
      if (isset($uriParts[2])) {
        $answerData = json_decode(file_get_contents('php://input'), true);
        $controller->UpdateAnswer($uriParts[2], $answerData['text']);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Answer ID is required for update.']);
      return;
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteAnswer($uriParts[2]);
        return;
      }
      http_response_code(400); // Bad Request - ID missing
      _json(['error' => 'Answer ID is required for delete.']);
      return;
      break;
    default:
      http_response_code(405);
      return;
      break;
  }
} elseif ($uriParts[0] === 'api' && $uriParts[1] === 'questions-answers') {
  $controller = $questions_answers_controller;
  switch ($requestMethod) {
    case 'POST':
      $data = json_decode(file_get_contents('php://input'), true);
      $controller->CreateQuestionAnswer($data['question_id'], $data['answer_id'], $data['is_correct']);
      break;
    case 'DELETE':
      if (isset($uriParts[2])) {
        $controller->DeleteQuestionAnswer($uriParts[2]);
      }
      break;
    default:
      http_response_code(405);
      break;
  }
} else {
  http_response_code(404); // Не найдено
}
