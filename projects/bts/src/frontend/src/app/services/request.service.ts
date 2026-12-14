import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../environments/environment';
import { BtsRequest, CreateRequestPayload } from '../models/models';

@Injectable({ providedIn: 'root' })
export class RequestService {
  private readonly apiUrl = environment.apiUrl;

  constructor(private http: HttpClient) {}

  getAll(): Observable<BtsRequest[]> {
    return this.http
      .get<BtsRequest[]>(`${this.apiUrl}/request/AllRequests`)
      .pipe(map((requests) => requests ?? []));
  }

  create(request: CreateRequestPayload): Observable<BtsRequest> {
    return this.http.post<BtsRequest>(`${this.apiUrl}/request/create`, request);
  }

  delete(requestId: number): Observable<void> {
    return this.http.delete<void>(`${this.apiUrl}/request/delete/${requestId}`);
  }
}
