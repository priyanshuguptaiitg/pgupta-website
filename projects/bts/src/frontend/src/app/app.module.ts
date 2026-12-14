import { NgModule } from '@angular/core';
import { BrowserModule } from '@angular/platform-browser';
import { HttpClientModule } from '@angular/common/http';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { AppRoutingModule } from './app-routing.module';

import { AppComponent } from './app.component';
import { HeaderComponent } from './shared/header/header.component';
import { FooterComponent } from './shared/footer/footer.component';
import { HomeComponent } from './home/home.component';
import { DescComponent } from './home/desc/desc.component';
import { LoginComponent } from './home/login/login.component';
import { ForgotPasswordComponent } from './home/forgot-password/forgot-password.component';
import { AdminComponent } from './admin/admin.component';
import { DashboardComponent } from './admin/dashboard/dashboard.component';
import { RequestsComponent } from './admin/dashboard/requests/requests.component';
import { RequestTableComponent } from './admin/dashboard/requests/request-table/request-table.component';
import { ManageUsersComponent } from './admin/dashboard/manage-users/manage-users.component';
import { UserTableComponent } from './admin/dashboard/manage-users/user-table/user-table.component';
import { ManageProjectsComponent } from './admin/dashboard/manage-projects/manage-projects.component';
import { ProjectTableComponent } from './admin/dashboard/manage-projects/project-table/project-table.component';
import { ProjectsComponent } from './projects/projects.component';
import { ProjectDetailsComponent } from './projects/project-details/project-details.component';
import { ProjectRolesTableComponent } from './projects/project-roles-table/project-roles-table.component';
import { AdminNavSwitchComponent } from './admin/admin-nav-switch/admin-nav-switch.component';
import { BrowserAnimationsModule } from '@angular/platform-browser/animations';
import { LayoutModule } from '@angular/cdk/layout';
import { MaterialModule } from './material/material.module';
import { AboutComponent } from './home/about/about.component';
import { ContactUsComponent } from './home/contact-us/contact-us.component';

@NgModule({
  declarations: [
    AppComponent,
    HeaderComponent,
    FooterComponent,
    HomeComponent,
    DescComponent,
    LoginComponent,
    ForgotPasswordComponent,
    AdminComponent,
    DashboardComponent,
    RequestsComponent,
    RequestTableComponent,
    ManageUsersComponent,
    UserTableComponent,
    ManageProjectsComponent,
    ProjectTableComponent,
    ProjectsComponent,
    ProjectDetailsComponent,
    ProjectRolesTableComponent,
    AdminNavSwitchComponent,
    AboutComponent,
    ContactUsComponent
  ],
  imports: [
    BrowserModule,
    AppRoutingModule,
    HttpClientModule,
    BrowserAnimationsModule,
    LayoutModule,
    MaterialModule,
    FormsModule,
    ReactiveFormsModule
  ],
  providers: [],
  bootstrap: [AppComponent]
})
export class AppModule { }
