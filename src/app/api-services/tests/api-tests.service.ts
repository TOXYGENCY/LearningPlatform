import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { catchError, forkJoin, Observable, of, pipe, switchMap } from 'rxjs';
import { apiUrl } from '../../app.config';
import { Test } from '../../domain-models/Test';
import { Block } from '../../domain-models/Block';
import { Question } from '../../domain-models/Question';
import { Answer } from '../../domain-models/Answer';
import { ApiQuestionsService } from './questions/api-questions.service';
import { TestResultData } from '../../domain-models/TestResultData';

@Injectable({ providedIn: 'root' })
export class ApiTestsService {
  constructor(private http: HttpClient, private apiQuestionsService: ApiQuestionsService) { }
  apiUrl: string = apiUrl;

  // Добавление теста с вопросами и блоками
  public AddTest(testData: Test): Observable<any> {
    return this.http.post(`${this.apiUrl}/tests`, testData);
  }

  // Получение одного теста
  public GetTestById(test_id: string): Observable<Test> {
    return this.http.get<Test>(`${this.apiUrl}/tests/${test_id}`);
  }

  // Получение всех тестов
  public GetAllTests(): Observable<Test[]> {
    return this.http.get<Test[]>(`${this.apiUrl}/tests`);
  }

  // Получение всех тестов пользователя
  public GetAllUserTests(user_id: string): Observable<Test[]> {
    return this.http.get<Test[]>(`${this.apiUrl}/tests/user/${user_id}`);
  }

  // Получение связанных вопросов
  public GetQuestionsByTestId(test_id: string): Observable<Question[]> {
    return this.http.get<Question[]>(`${this.apiUrl}/tests/${test_id}/questions`);
  }

  // NEW METHOD: For student (role 1) - Get results for tests *they* took
  // Calls GET /api/users/{userId}/test-results
  public getUserTestResults(userId: string): Observable<TestResultData[]> {
    return this.http.get<TestResultData[]>(`${this.apiUrl}/users/${userId}/test-results`);
  }

  // NEW METHOD: For admin/teacher (roles 2/3) - Get results for all users on all tests
  // Calls GET /api/tests/results
  public getAllTestResults(): Observable<TestResultData[]> {
    return this.http.get<TestResultData[]>(`${this.apiUrl}/tests/results`);
  }

  public GetAnswersByTestId(test_id: string): Observable<Answer[][]> {
    // 1. Начинаем с получения вопросов по тесту
    return this.GetQuestionsByTestId(test_id).pipe(
      // 2. Используем switchMap, чтобы перейти от Observable<Question[]>
      //    к новому Observable, который будет результатом следующих операций.
      //    switchMap удобен, если GetQuestionsByTestId вдруг может выдать несколько раз
      //    или если нам просто нужен удобный оператор для перехода.
      switchMap(questions => {
        // Если вопросов нет, возвращаем Observable пустого массива массивов сразу
        if (!questions || questions.length === 0) {
          return of([]);
        }

        // 3. Теперь у нас есть массив вопросов (questions: Question[]).
        //    Нам нужно для каждого вопроса создать Observable, который получит ответы.
        //    Используем map для преобразования массива Question[] в массив Observable<Answer[]>
        const answerObservables: Observable<Answer[]>[] = questions.map(question => {
          // Для каждого вопроса вызываем сервис для получения ответов
          // Добавляем обработку ошибок для КАЖДОГО запроса ответов
          return this.apiQuestionsService.GetAnswersByQuestionId(question.id!).pipe(
            catchError(error => {
              // Логируем ошибку, но возвращаем Observable пустого массива ответов
              // чтобы не прерывать весь forkJoin из-за ошибки в одном вопросе
              console.error(`Ошибка при получении ответов для вопроса ${question.id}:`, error);
              return of([]); // Важно вернуть Observable!
            })
          );
        });

        // 4. Используем forkJoin, чтобы дождаться завершения ВСЕХ Observable в массиве answerObservables
        //    forkJoin выдаст ОДНО значение, которое будет массивом результатов из каждого Observable.
        //    Результат будет иметь тип Observable<Answer[][]>.
        return forkJoin(answerObservables);
      }),
      // 5. Добавляем общую обработку ошибок на случай, если не удалось получить даже список вопросов
      catchError(error => {
        console.error('Ошибка при получении списка вопросов:', error);
        // В случае ошибки получения вопросов, возвращаем Observable пустого массива массивов
        return of([]);
      })
    );
  }

  // Отправка ответов
  public SubmitTestAnswers(user_id: string, test_id: string, answers: any): Observable<any> {
    return this.http.post(`${this.apiUrl}/tests/${test_id}/submit/${user_id}`, answers);
  }

  // Обновить тест
  public UpdateTest(test_id: string, testData: Test): Observable<any> {
    return this.http.put(`${this.apiUrl}/tests/${test_id}`, testData);
  }

  // Удаление теста
  public DeleteTestById(id: string): Observable<any> {
    return this.http.delete(`${this.apiUrl}/tests/${id}`);
  }

  public GetBlockByTestId(test_id: string): Observable<Block> {
    return this.http.get<Block>(`${this.apiUrl}/tests/${test_id}/blocks`);
  }

}
