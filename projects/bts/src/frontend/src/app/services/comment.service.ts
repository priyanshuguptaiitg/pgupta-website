import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { AddCommentPayload, Comment } from '../models/models';

@Injectable({ providedIn: 'root' })
export class CommentService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  getByBug(bugId: number): Observable<Comment[]> {
    return this.http
      .get<Comment[]>(`${this.apiUrl}/comment/bug/${bugId}`)
      .pipe(map((comments) => comments ?? []));
  }

  add(comment: AddCommentPayload): Observable<Comment> {
    return this.http.post<Comment>(`${this.apiUrl}/comment/addComment`, comment);
  }
}
