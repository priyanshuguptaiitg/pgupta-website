import { Component, OnInit } from '@angular/core';
import { FormControl, Validators } from '@angular/forms';
import { AuthService } from '../../services/auth.service';
import { RequestService } from '../../services/request.service';

@Component({
  selector: 'app-forgot-password',
  templateUrl: './forgot-password.component.html',
  styleUrls: ['./forgot-password.component.css']
})
export class ForgotPasswordComponent implements OnInit {
  email = new FormControl('', [Validators.required, Validators.email]);
  message = '';
  errorMessage = '';
  sending = false;

  constructor(private auth: AuthService, private requestService: RequestService) { }

  ngOnInit(): void {
  }

  getErrorMessage() {
    if (this.email.hasError('required')) {
      return 'You must enter a value';
    }

    return this.email.hasError('email') ? 'Not a valid email' : '';
  }

  onSend(): void {
    if (this.email.invalid) {
      this.email.markAsTouched();
      return;
    }

    const current = this.auth.getCurrentUser();
    const userId = current ? current.userId : 1;
    const email = this.email.value || '';

    this.sending = true;
    this.message = '';
    this.errorMessage = '';

    this.requestService.create({
      user: { userId },
      requestDescription: 'Password reset requested for ' + email,
      requestType: 'Password'
    }).subscribe({
      next: () => {
        this.sending = false;
        this.message = 'Your password reset request has been submitted.';
        this.email.reset('');
      },
      error: () => {
        this.sending = false;
        this.errorMessage = 'Could not submit your request. Please try again.';
      }
    });
  }

}
