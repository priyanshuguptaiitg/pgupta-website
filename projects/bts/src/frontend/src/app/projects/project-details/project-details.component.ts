import { Component, OnInit } from '@angular/core';
import { FormControl, Validators } from '@angular/forms';
import { ActivatedRoute } from '@angular/router';
import { AuthService } from '../../services/auth.service';
import { BugService } from '../../services/bug.service';
import { CommentService } from '../../services/comment.service';
import { ProjectService } from '../../services/project.service';
import { Bug, BugState, Comment, Project } from '../../models/models';

@Component({
  selector: 'app-project-details',
  templateUrl: './project-details.component.html',
  styleUrls: ['./project-details.component.css']
})
export class ProjectDetailsComponent implements OnInit {
  projectId = 0;
  project: Project | null = null;

  bugs: Bug[] = [];
  displayedColumns: string[] = ['title', 'priority', 'state', 'deadline'];
  loadingBugs = false;
  bugsError = '';

  selectedBug: Bug | null = null;
  comments: Comment[] = [];
  loadingComments = false;
  commentsError = '';

  title = new FormControl('', [Validators.required]);
  priority = new FormControl(3, [Validators.required, Validators.min(1), Validators.max(5)]);
  deadline = new FormControl('', [Validators.required]);
  raiseMessage = '';
  raiseError = '';
  raising = false;

  commentText = new FormControl('', [Validators.required]);
  commentMessage = '';
  commentError = '';
  addingComment = false;

  constructor(
    private route: ActivatedRoute,
    private auth: AuthService,
    private bugService: BugService,
    private commentService: CommentService,
    private projectService: ProjectService
  ) { }

  ngOnInit(): void {
    const raw = this.route.snapshot.paramMap.get('id');
    this.projectId = raw ? Number(raw) : 0;
    this.loadProject();
    this.loadBugs();
  }

  loadProject(): void {
    this.projectService.getAll().subscribe({
      next: (projects) => {
        this.project = projects.find((p) => p.projectId === this.projectId) || null;
      },
      error: () => {
        this.project = null;
      }
    });
  }

  loadBugs(): void {
    this.loadingBugs = true;
    this.bugsError = '';
    this.bugService.getByProject(this.projectId).subscribe({
      next: (bugs) => {
        this.bugs = bugs;
        this.loadingBugs = false;
      },
      error: () => {
        this.bugsError = 'Could not load bugs.';
        this.loadingBugs = false;
      }
    });
  }

  selectBug(bug: Bug): void {
    this.selectedBug = bug;
    this.comments = [];
    this.commentMessage = '';
    this.commentError = '';
    this.loadComments();
  }

  loadComments(): void {
    if (!this.selectedBug) {
      return;
    }
    this.loadingComments = true;
    this.commentsError = '';
    this.commentService.getByBug(this.selectedBug.bugId).subscribe({
      next: (comments) => {
        this.comments = comments;
        this.loadingComments = false;
      },
      error: () => {
        this.commentsError = 'Could not load comments.';
        this.loadingComments = false;
      }
    });
  }

  onRaise(): void {
    if (this.title.invalid || this.deadline.invalid || this.priority.invalid) {
      this.title.markAsTouched();
      this.deadline.markAsTouched();
      this.priority.markAsTouched();
      return;
    }

    const current = this.auth.getCurrentUser();
    const userId = current ? current.userId : 1;
    const deadlineRaw = this.deadline.value || '';

    this.raising = true;
    this.raiseMessage = '';
    this.raiseError = '';

    this.bugService.raise({
      title: this.title.value || '',
      project: { projectId: this.projectId },
      user: { userId },
      priority: Number(this.priority.value || 1),
      deadline: deadlineRaw ? new Date(deadlineRaw + 'T00:00:00.000Z').toISOString() : new Date().toISOString(),
      state: 'Raised' as BugState
    }).subscribe({
      next: () => {
        this.raising = false;
        this.raiseMessage = 'Bug raised.';
        this.title.reset('');
        this.deadline.reset('');
        this.priority.setValue(3);
        this.loadBugs();
      },
      error: () => {
        this.raising = false;
        this.raiseError = 'Could not raise bug. Please try again.';
      }
    });
  }

  onAddComment(): void {
    if (!this.selectedBug) {
      return;
    }
    if (this.commentText.invalid) {
      this.commentText.markAsTouched();
      return;
    }

    const current = this.auth.getCurrentUser();
    const userId = current ? current.userId : 1;

    this.addingComment = true;
    this.commentMessage = '';
    this.commentError = '';

    this.commentService.add({
      description: this.commentText.value || '',
      bug: { bugId: this.selectedBug.bugId },
      user: { userId },
      timestamp: new Date().toISOString()
    }).subscribe({
      next: () => {
        this.addingComment = false;
        this.commentMessage = 'Comment added.';
        this.commentText.reset('');
        this.loadComments();
      },
      error: () => {
        this.addingComment = false;
        this.commentError = 'Could not add comment. Please try again.';
      }
    });
  }

}
