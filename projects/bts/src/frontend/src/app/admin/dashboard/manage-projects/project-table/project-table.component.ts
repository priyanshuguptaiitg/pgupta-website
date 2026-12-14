import { Component, OnInit } from '@angular/core';
import { Project } from '../../../../models/models';
import { ProjectService } from '../../../../services/project.service';

@Component({
  selector: 'app-project-table',
  templateUrl: './project-table.component.html',
  styleUrls: ['./project-table.component.css']
})
export class ProjectTableComponent implements OnInit {
  displayedColumns: string[] = ['projectId', 'projectName', 'description', 'startDate', 'actions'];
  projects: Project[] = [];
  loading = false;
  errorMessage = '';

  constructor(private projectService: ProjectService) { }

  ngOnInit(): void {
    this.reload();
  }

  reload(): void {
    this.loading = true;
    this.errorMessage = '';
    this.projectService.getAll().subscribe({
      next: (projects) => {
        this.projects = projects;
        this.loading = false;
      },
      error: () => {
        this.errorMessage = 'Could not load projects.';
        this.loading = false;
      }
    });
  }

  delete(project: Project): void {
    if (!confirm('Delete ' + project.projectName + '?')) {
      return;
    }
    this.projectService.delete(project.projectId).subscribe({
      next: () => this.reload(),
      error: () => {
        this.errorMessage = 'Could not delete project.';
      }
    });
  }

}
