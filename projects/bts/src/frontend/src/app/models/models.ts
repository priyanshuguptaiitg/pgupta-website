export type UserType = 'Admin' | 'Manager' | 'Employee';

export interface User {
  userId: number;
  userName: string;
  email: string;
  password?: string | null;
  userType: UserType;
}

export interface Project {
  projectId: number;
  projectName: string;
  description: string;
  startDate: string;
  manager?: User | null;
}

export type BugState = 'Raised' | 'Active' | 'Resolved' | 'Closed';

export interface Bug {
  bugId: number;
  title: string;
  priority: number;
  deadline: string;
  state: BugState;
  project?: Project | null;
  user?: User | null;
}

export interface Comment {
  commentId: number;
  description: string;
  timestamp: string;
  bug?: Bug | null;
  user?: User | null;
}

export type RequestType = 'Password' | 'Project' | 'Others';

export interface BtsRequest {
  requestId: number;
  requestDescription: string;
  requestType: RequestType;
  requestTime: string;
  requesterName: string;
  user?: User | null;
}

export interface CreateUserPayload {
  userId: number;
  userName: string;
  email: string;
  password: string;
  userType: UserType;
}

export interface CreateProjectPayload {
  projectId: number;
  projectName: string;
  description: string;
  startDate: string;
  manager: { userId: number };
}

export interface RaiseBugPayload {
  title: string;
  project: { projectId: number };
  user: { userId: number };
  priority: number;
  deadline: string;
  state: BugState;
}

export interface UpdateBugPayload {
  priority?: number;
  state?: BugState;
}

export interface AddCommentPayload {
  description: string;
  bug: { bugId: number };
  user: { userId: number };
  timestamp: string;
}

export interface CreateRequestPayload {
  user: { userId: number };
  requestDescription: string;
  requestType: RequestType;
}
