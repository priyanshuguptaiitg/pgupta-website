import { Component, OnInit } from '@angular/core';
import { User } from '../../../../models/models';
import { UserService } from '../../../../services/user.service';

@Component({
  selector: 'app-user-table',
  templateUrl: './user-table.component.html',
  styleUrls: ['./user-table.component.css']
})
export class UserTableComponent implements OnInit {
  displayedColumns: string[] = ['userId', 'userName', 'email', 'userType', 'actions'];
  users: User[] = [];
  loading = false;
  errorMessage = '';

  constructor(private userService: UserService) { }

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.loading = true;
    this.errorMessage = '';
    this.userService.getAll().subscribe({
      next: (users) => {
        this.users = users;
        this.loading = false;
      },
      error: () => {
        this.errorMessage = 'Could not load users.';
        this.loading = false;
      }
    });
  }

  delete(user: User): void {
    if (!confirm('Delete ' + user.userName + '?')) {
      return;
    }
    this.userService.delete(user.userId).subscribe({
      next: () => this.reload(),
      error: () => {
        this.errorMessage = 'Could not delete user.';
      }
    });
  }

}
