import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AdminNavSwitchComponent } from './admin-nav-switch.component';

describe('AdminNavSwitchComponent', () => {
  let component: AdminNavSwitchComponent;
  let fixture: ComponentFixture<AdminNavSwitchComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AdminNavSwitchComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AdminNavSwitchComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
