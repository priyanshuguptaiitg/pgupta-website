import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { Project } from '../models/models';
import { ProjectService } from '../services/project.service';

@Component({
  selector: 'app-projects',
  templateUrl: './projects.component.html',
  styleUrls: ['./projects.component.css']
})
export class ProjectsComponent implements OnInit {
  projects: Project[] = [];
  loading = false;
  errorMessage = '';

  constructor(private projectService: ProjectService, private router: Router) { }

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

  open(project: Project): void {
    this.router.navigate(['/projects', project.projectId]);
  }

}
