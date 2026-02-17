import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HeaderComponent } from '../header/header.component';
import { Observable, catchError, forkJoin, map, of, switchMap } from 'rxjs';
import { TableModule } from 'primeng/table';
import { CardModule } from 'primeng/card';
import { ProgressSpinnerModule } from 'primeng/progressspinner';
import { ApiTestsService } from '../api-services/tests/api-tests.service';
import { User } from '../domain-models/User';
import { TestResultData } from '../domain-models/TestResultData';

// Define necessary interfaces (ideally in shared models files)
// Structure for our Angular component's display array
interface DisplayTestResult {
  testTitle: string;
  score: string; // e.g., "9/10"
  userName?: string; // Only for admin/teacher view
}

@Component({
  selector: 'app-results-page',
  standalone: true,
  imports: [
    CommonModule,
    HeaderComponent,
    TableModule,
    CardModule,
    ProgressSpinnerModule
  ],
  templateUrl: './results-page.component.html',
  styleUrl: './results-page.component.scss'
})
export class ResultsPageComponent implements OnInit {

  user: User | null = null;
  testResults: DisplayTestResult[] = [];
  loading: boolean = true;
  error: string | null = null;

  constructor(private apiTestsService: ApiTestsService) { }

  ngOnInit(): void {
    this.loadCurrentUser();
    if (this.user) {
      this.loadTestResults();
    } else {
      this.error = 'User not logged in.';
      this.loading = false;
    }
  }

  private loadCurrentUser(): void {
    const currentUser = sessionStorage.getItem('CurrentUser');
    if (currentUser) {
      try {
        this.user = JSON.parse(currentUser);
      } catch (e) {
        console.error("Failed to parse user from session storage:", e);
        this.user = null;
        this.error = 'Failed to load user data.';
      }
    } else {
      console.warn("No user found in session storage.");
    }
  }

  private loadTestResults(): void {
    this.loading = true;
    this.error = null; // Clear previous errors

    let resultsObservable: Observable<TestResultData[]>;

    if (this.user!.user_type === 1) { // Student
      // Fetch results only for the current student
      resultsObservable = this.apiTestsService.getUserTestResults(this.user!.id!!);
    } else { // Admin or Teacher
      // Fetch results for all users
      resultsObservable = this.apiTestsService.getAllTestResults();
    }

    resultsObservable.pipe(
      map(resultsData => {
        // Map the backend data to our display structure
        return resultsData.map(item => {
          const displayItem: DisplayTestResult = {
            testTitle: item.testTitle,
            score: `${item.correctAnswers}/${item.totalQuestions}`
          };
          if (this.user!.user_type > 1) { // Add user name for admin/teacher view
            displayItem.userName = item.userName;
          }
          return displayItem;
        });
      }),
      catchError(err => {
        console.error('Error loading test results:', err);
        this.error = 'Failed to load test results. Please try again later.';
        return of([]); // Return empty array on error to complete the observable
      })
    ).subscribe({
      next: (displayResults) => {
        this.testResults = displayResults;
        this.loading = false;
      },
      error: (err) => {
        // catchError already handled setting this.error and returning empty array
        this.loading = false; // Ensure loading is turned off
        // err is the empty array from catchError, the actual error is logged there
      }
    });
  }
}