import { Component, OnInit } from '@angular/core';
import { BtsRequest } from '../../../../models/models';
import { RequestService } from '../../../../services/request.service';

@Component({
  selector: 'app-request-table',
  templateUrl: './request-table.component.html',
  styleUrls: ['./request-table.component.css']
})
export class RequestTableComponent implements OnInit {
  displayedColumns: string[] = ['requestType', 'requesterName', 'requestDescription', 'requestTime', 'actions'];
  requests: BtsRequest[] = [];
  loading = false;
  errorMessage = '';

  constructor(private requestService: RequestService) { }

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.loading = true;
    this.errorMessage = '';
    this.requestService.getAll().subscribe({
      next: (requests) => {
        this.requests = requests;
        this.loading = false;
      },
      error: () => {
        this.errorMessage = 'Could not load requests.';
        this.loading = false;
      }
    });
  }

  delete(request: BtsRequest): void {
    if (!confirm('Delete this request?')) {
      return;
    }
    this.requestService.delete(request.requestId).subscribe({
      next: () => this.reload(),
      error: () => {
        this.errorMessage = 'Could not delete request.';
      }
    });
  }

}
