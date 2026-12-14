import { Component, OnInit, ViewChild } from '@angular/core';
import { FormControl, Validators } from '@angular/forms';
import { UserTableComponent } from './user-table/user-table.component';
import { UserService } from '../../../services/user.service';
import { CreateUserPayload, UserType } from '../../../models/models';

@Component({
  selector: 'app-manage-users',
  templateUrl: './manage-users.component.html',
  styleUrls: ['./manage-users.component.css']
})
export class ManageUsersComponent implements OnInit {
  @ViewChild(UserTableComponent) userTable?: UserTableComponent;

  name = new FormControl('', [Validators.required]);
  email = new FormControl('', [Validators.required, Validators.email]);
  password = new FormControl('', [Validators.required]);
  type = new FormControl('Employee', [Validators.required]);
  message = '';
  errorMessage = '';
  saving = false;

  constructor(private userService: UserService) { }

  ngOnInit(): void {
  }

  onAdd(): void {
    if (this.name.invalid || this.email.invalid || this.password.invalid) {
      this.name.markAsTouched();
      this.email.markAsTouched();
      this.password.markAsTouched();
      return;
    }

    const payload: CreateUserPayload = {
      userId: 0,
      userName: this.name.value || '',
      email: this.email.value || '',
      password: this.password.value || '',
      userType: (this.type.value || 'Employee') as UserType
    };

    this.saving = true;
    this.message = '';
    this.errorMessage = '';

    this.userService.add(payload).subscribe({
      next: () => {
        this.saving = false;
        this.message = 'User added.';
        this.name.reset('');
        this.email.reset('');
        this.password.reset('');
        this.type.setValue('Employee');
        this.userTable?.reload();
      },
      error: () => {
        this.saving = false;
        this.errorMessage = 'Could not add user. Please try again.';
      }
    });
  }

}
