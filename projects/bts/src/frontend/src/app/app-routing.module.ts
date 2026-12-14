import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { AboutComponent } from './home/about/about.component';
import { HomeComponent } from './home/home.component';
import { ForgotPasswordComponent } from './home/forgot-password/forgot-password.component';
import { LoginComponent } from './home/login/login.component';
import { ContactUsComponent } from './home/contact-us/contact-us.component';
import { AdminComponent } from './admin/admin.component';
import { RequestsComponent } from './admin/dashboard/requests/requests.component';
import { ManageUsersComponent } from './admin/dashboard/manage-users/manage-users.component';
import { ManageProjectsComponent } from './admin/dashboard/manage-projects/manage-projects.component';

const routes: Routes = [
  { path: '', redirectTo: '/home/login', pathMatch:'full'},
  { path: 'home', component: HomeComponent, children: [
    { path: 'about', component: AboutComponent },
    { path: 'contact-us', component: ContactUsComponent },
    { path: 'login', component: LoginComponent },
    { path: 'forgot-password', component: ForgotPasswordComponent }
  ] },
  { path: 'admin:id', component: AdminComponent, children: [
    { path: 'requests', component: RequestsComponent },
    { path: 'manage-users', component: ManageUsersComponent },
    { path: 'manage-projects', component: ManageProjectsComponent },
  ] },
  
];

@NgModule({
  imports: [RouterModule.forRoot(routes)],
  exports: [RouterModule]
})
export class AppRoutingModule { }
