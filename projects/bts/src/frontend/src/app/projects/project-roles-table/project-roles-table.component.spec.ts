import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ProjectRolesTableComponent } from './project-roles-table.component';

describe('ProjectRolesTableComponent', () => {
  let component: ProjectRolesTableComponent;
  let fixture: ComponentFixture<ProjectRolesTableComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ProjectRolesTableComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ProjectRolesTableComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
