import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { CreateUserPayload, User } from '../models/models';

@Injectable({ providedIn: 'root' })
export class UserService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  getAll(): Observable<User[]> {
    return this.http
      .get<User[]>(`${this.apiUrl}/user/AllUsers`)
      .pipe(map((users) => users ?? []));
  }

  add(user: CreateUserPayload): Observable<User> {
    return this.http.post<User>(`${this.apiUrl}/user/addUser`, user);
  }

  delete(userId: number): Observable<void> {
    return this.http.delete<void>(`${this.apiUrl}/user/delete/${userId}`);
  }
}
