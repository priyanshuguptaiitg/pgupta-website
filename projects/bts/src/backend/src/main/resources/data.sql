-- Demo seed data. Runs on every startup; INSERT IGNORE keeps re-runs idempotent.
-- Log in with: admin@bts.dev / admin123 (Admin), manager@bts.dev / manager123 (Manager),
-- employee@bts.dev / employee123 (Employee).

INSERT IGNORE INTO users (user_id, user_name, email, password, user_type) VALUES
  (1, 'Admin', 'admin@bts.dev', 'admin123', 0),
  (2, 'Mira Manager', 'manager@bts.dev', 'manager123', 1),
  (3, 'Sam Employee', 'employee@bts.dev', 'employee123', 2);

INSERT IGNORE INTO project (project_id, project_name, description, start_date, manager_user_id) VALUES
  (1, 'Portfolio Website', 'The personal portfolio site this project page belongs to.', CURRENT_TIMESTAMP, 2);

INSERT IGNORE INTO bug (bug_id, title, priority, deadline, state, project_id, user_id) VALUES
  (1, 'Login button misaligned on mobile', 2, '2026-12-20 00:00:00', 1, 1, 3),
  (2, 'Chart renders empty on Safari', 3, '2026-12-25 00:00:00', 0, 1, 3),
  (3, 'Typo on the about page', 1, '2026-12-18 00:00:00', 2, 1, 3);

INSERT IGNORE INTO comments (comment_id, description, timestamp, bug_id, user_id) VALUES
  (1, 'Reproduced on Chrome 120, iOS 17.', CURRENT_TIMESTAMP, 1, 3);

INSERT IGNORE INTO requests (request_id, user_user_id, request_description, request_type, request_time) VALUES
  (1, 3, 'Please reset my password', 0, CURRENT_TIME);
