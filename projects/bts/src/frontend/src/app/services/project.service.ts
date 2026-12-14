import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { CreateProjectPayload, Project } from '../models/models';

@Injectable({ providedIn: 'root' })
export class ProjectService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  getAll(): Observable<Project[]> {
    return this.http
      .get<Project[]>(`${this.apiUrl}/project/AllProjects`)
      .pipe(map((projects) => projects ?? []));
  }

  create(project: CreateProjectPayload): Observable<Project> {
    return this.http.post<Project>(`${this.apiUrl}/project/createProject`, project);
  }

  delete(projectId: number): Observable<void> {
    return this.http.delete<void>(`${this.apiUrl}/project/delete/${projectId}`);
  }
}
