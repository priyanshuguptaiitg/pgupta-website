import { Component, OnInit, ViewChild } from '@angular/core';
import { FormControl, Validators } from '@angular/forms';
import { ProjectTableComponent } from './project-table/project-table.component';
import { ProjectService } from '../../../services/project.service';
import { AuthService } from '../../../services/auth.service';
import { CreateProjectPayload } from '../../../models/models';

@Component({
  selector: 'app-manage-projects',
  templateUrl: './manage-projects.component.html',
  styleUrls: ['./manage-projects.component.css']
})
export class ManageProjectsComponent implements OnInit {
  @ViewChild(ProjectTableComponent) projectTable?: ProjectTableComponent;

  name = new FormControl('', [Validators.required]);
  description = new FormControl('', [Validators.required]);
  startDate = new FormControl('');
  message = '';
  errorMessage = '';
  saving = false;

  constructor(private projectService: ProjectService, private auth: AuthService) { }

  ngOnInit(): void {
  }

  onCreate(): void {
    if (this.name.invalid || this.description.invalid) {
      this.name.markAsTouched();
      this.description.markAsTouched();
      return;
    }

    const current = this.auth.getCurrentUser();
    const managerId = current ? current.userId : 1;
    const startRaw = this.startDate.value;

    const payload: CreateProjectPayload = {
      projectId: 0,
      projectName: this.name.value || '',
      description: this.description.value || '',
      startDate: startRaw ? new Date(startRaw + 'T00:00:00.000Z').toISOString() : new Date().toISOString(),
      manager: { userId: managerId }
    };

    this.saving = true;
    this.message = '';
    this.errorMessage = '';

    this.projectService.create(payload).subscribe({
      next: () => {
        this.saving = false;
        this.message = 'Project created.';
        this.name.reset('');
        this.description.reset('');
        this.startDate.reset('');
        this.projectTable?.reload();
      },
      error: () => {
        this.saving = false;
        this.errorMessage = 'Could not create project. Please try again.';
      }
    });
  }

}
