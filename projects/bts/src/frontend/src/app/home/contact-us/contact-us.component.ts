import { Component, OnInit } from '@angular/core';
import { FormControl, Validators } from '@angular/forms';
import { AuthService } from '../../services/auth.service';
import { RequestService } from '../../services/request.service';

@Component({
  selector: 'app-contact-us',
  templateUrl: './contact-us.component.html',
  styleUrls: ['./contact-us.component.css']
})
export class ContactUsComponent implements OnInit {
  email = new FormControl('', [Validators.required, Validators.email]);
  issueType = new FormControl('Others');
  description = new FormControl('');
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

  onSubmit(): void {
    if (this.email.invalid) {
      this.email.markAsTouched();
      return;
    }

    const current = this.auth.getCurrentUser();
    const userId = current ? current.userId : 1;
    const description = this.description.value || this.email.value || '';

    this.sending = true;
    this.message = '';
    this.errorMessage = '';

    this.requestService.create({
      user: { userId },
      requestDescription: description,
      requestType: 'Others'
    }).subscribe({
      next: () => {
        this.sending = false;
        this.message = 'Thanks — your message has been submitted.';
        this.description.reset('');
      },
      error: () => {
        this.sending = false;
        this.errorMessage = 'Could not submit your message. Please try again.';
      }
    });
  }

}
