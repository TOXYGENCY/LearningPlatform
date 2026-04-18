import { ApplicationConfig } from '@angular/core';
import { provideHttpClient } from '@angular/common/http'
import { provideRouter } from '@angular/router';
import { provideAnimations } from '@angular/platform-browser/animations';

import { routes } from './app.routes';

export const appConfig: ApplicationConfig = {
  providers: [provideRouter(routes), provideHttpClient(), provideAnimations()]
};

export const test_apiUrl: string = 'https://localhost:7150/api/v1';
export const apiUrl: string = 'http://127.0.0.1:8080/api';

export const extraShortTitleEn: string = 'LP';
export const shortTitleEn: string = 'Learning Platform';
export const fullProjectTitleEn: string = 'Learning Platform';

export const extraShortTitleRu: string = 'ПО';
export const shortTitleRu: string = 'Платформа для обучения';
export const fullTitleRu: string = 'Платформа для обучения';
export const fullProjectTitleRu: string = 'Платформа для обучения';