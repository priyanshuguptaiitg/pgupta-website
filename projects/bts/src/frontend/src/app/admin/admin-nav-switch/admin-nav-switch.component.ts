import { Component, Input, OnInit } from '@angular/core';

@Component({
  selector: 'app-admin-nav-switch',
  templateUrl: './admin-nav-switch.component.html',
  styleUrls: ['./admin-nav-switch.component.css']
})
export class AdminNavSwitchComponent implements OnInit {
  @Input() userId = 0;

  constructor() { }

  ngOnInit(): void {
  }

}
