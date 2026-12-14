import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { Bug, RaiseBugPayload, UpdateBugPayload } from '../models/models';

@Injectable({ providedIn: 'root' })
export class BugService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  getAll(): Observable<Bug[]> {
    return this.http
      .get<Bug[]>(`${this.apiUrl}/bug/AllBugs`)
      .pipe(map((bugs) => bugs ?? []));
  }

  getByProject(projectId: number): Observable<Bug[]> {
    return this.http
      .get<Bug[]>(`${this.apiUrl}/bug/project/${projectId}`)
      .pipe(map((bugs) => bugs ?? []));
  }

  raise(bug: RaiseBugPayload): Observable<Bug> {
    return this.http.post<Bug>(`${this.apiUrl}/bug/raiseBug`, bug);
  }

  update(bugId: number, changes: UpdateBugPayload): Observable<Bug> {
    return this.http.put<Bug>(`${this.apiUrl}/bug/update/${bugId}`, changes);
  }

  delete(bugId: number): Observable<void> {
    return this.http.delete<void>(`${this.apiUrl}/bug/delete/${bugId}`);
  }
}
