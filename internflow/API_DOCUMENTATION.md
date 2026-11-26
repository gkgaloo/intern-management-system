# InternFlow — REST API Documentation

**Intern Task & Workflow Management System**  
*Assign. Track. Review. Grow.*

---

## 1. Overview & Architecture

InternFlow backend is built using native **PHP 8+** with **MySQL 8+ / MariaDB** via **PDO** (Prepared Statements). All data exchange utilizes JSON formatted payloads (with the exception of multipart/form-data for deliverable uploads and binary streams for file downloads).

### Base URLs
- **Root Relative**: `api/` (e.g. `api/auth/login.php`)
- **Pages Relative**: `../api/` (e.g. `../api/dashboard/supervisor.php`)
- **Absolute Local**: `http://localhost/Intern%20task%20flow/internflow/api/`

---

## 2. Authentication & Security

### Session Management
- Sessions use secure cookies (`HttpOnly`, `SameSite=Lax`).
- Session IDs are regenerated upon login via `session_regenerate_id(true)` to prevent session fixation attacks.
- Session timeout is enforced after 24 hours of inactivity.

### CSRF Protection
All state-changing HTTP requests (`POST`, `PUT`, `DELETE`) require a CSRF token:
- **Header**: `X-CSRF-Token: <token>`
- **Token Source**: Returned in `api/auth/login.php` or `api/auth/check-session.php`.

### Standard Response Envelope
```json
{
  "success": true,
  "message": "Operation description",
  "data": { ... }
}
```

Error Response:
```json
{
  "success": false,
  "message": "Error description",
  "data": null
}
```

---

## 3. Seed User Credentials

| Role | Name | Email | Password | Features / Flags |
|---|---|---|---|---|
| **Supervisor / Admin** | Raju Mesfin | `raju@internflow.com` | `Admin@1234` | Full supervisor permissions |
| **Intern** | Geleta Korma | `geleta@internflow.com` | `Intern@1234` | Regular active intern |
| **First-Time Intern** | Hana Tesfaye | `hana@internflow.com` | `Temp@1234` | `must_change_password: true` |

---

## 4. API Endpoints Reference

### 4.1 Authentication (`/api/auth/`)

#### `POST /api/auth/login.php`
Authenticate user with email and password.
- **Access**: Public (Rate limited to 5 attempts per 15 min)
- **Request Body**:
  ```json
  {
    "email": "raju@internflow.com",
    "password": "Admin@1234",
    "remember_me": false
  }
  ```
- **Response `200 OK`**:
  ```json
  {
    "success": true,
    "message": "Login successful",
    "data": {
      "user": {
        "id": 1,
        "full_name": "Raju Mesfin",
        "email": "raju@internflow.com",
        "role": "supervisor",
        "must_change_password": false
      },
      "redirect": "pages/supervisor-dashboard.html",
      "csrf_token": "a1b2c3d4..."
    }
  }
  ```

#### `GET /api/auth/check-session.php`
Verify current active session and retrieve logged-in user profile.
- **Access**: Authenticated Session
- **Response `200 OK`**:
  ```json
  {
    "success": true,
    "message": "Session active",
    "data": {
      "user": { "id": 1, "full_name": "Raju Mesfin", "role": "supervisor" },
      "csrf_token": "a1b2c3d4..."
    }
  }
  ```

#### `POST /api/auth/change-password.php`
Change account password (used for first login or profile settings).
- **Access**: Authenticated Session
- **Request Body**:
  ```json
  {
    "current_password": "Temp@1234",
    "new_password": "NewSecurePassword@123",
    "confirm_password": "NewSecurePassword@123"
  }
  ```

#### `POST /api/auth/reset-password.php`
Public reset request simulation.
- **Access**: Public
- **Request Body**: `{"email": "geleta@internflow.com"}`

#### `POST /api/auth/logout.php`
Destroy session and invalidate session cookie.
- **Access**: Authenticated Session

---

### 4.2 Dashboards (`/api/dashboard/`)

#### `GET /api/dashboard/supervisor.php`
Aggregated overview KPIs for supervisor.
- **Access**: Supervisor only
- **Response Data**:
  - `stats`: Total interns, active tasks, pending reviews, completed tasks, overall completion rate.
  - `recent_tasks`: List of latest 5 active tasks.
  - `pending_reviews`: Submissions awaiting evaluation.
  - `recent_activities`: System activity log feed.

#### `GET /api/dashboard/intern.php`
Intern personal dashboard metrics and feedback.
- **Access**: Intern only
- **Response Data**:
  - `stats`: Assigned tasks, completed tasks, in-progress tasks, pending reviews, calculated overall progress percentage.
  - `tasks`: Active and upcoming tasks assigned to this intern.
  - `recent_feedback`: Supervisor reviews and critiques.

---

### 4.3 Users & Interns (`/api/users/`)

#### `GET /api/users/list.php`
List user accounts with search and role filtering.
- **Access**: Supervisor only
- **Query Params**:
  - `role`: `intern` | `supervisor` | `all`
  - `status`: `active` | `inactive` | `all`
  - `search`: string keyword

#### `POST /api/users/create.php`
Create a new intern or supervisor account with auto-generated temporary password.
- **Access**: Supervisor only
- **Request Body**:
  ```json
  {
    "full_name": "Biruk Abebe",
    "email": "biruk@internflow.com",
    "role": "intern",
    "phone": "+251 911 000 111",
    "university": "Addis Ababa University",
    "department": "Software Engineering",
    "internship_position": "Backend Developer Intern",
    "start_date": "2026-06-01",
    "end_date": "2026-08-31"
  }
  ```

#### `GET /api/users/view.php?id={id}`
Retrieve full user profile and task statistics.
- **Access**: Authenticated (Supervisor or Self)

#### `POST /api/users/update.php`
Update user profile metadata.
- **Access**: Authenticated (Supervisor or Self)
- **Request Body**: `{"id": 2, "full_name": "...", "phone": "...", "bio": "..."}`

#### `POST /api/users/toggle-status.php`
Activate or deactivate a user account.
- **Access**: Supervisor only
- **Request Body**: `{"user_id": 2, "status": "inactive"}`

#### `POST /api/users/reset-password.php`
Supervisor generates a new temporary password for an intern.
- **Access**: Supervisor only
- **Request Body**: `{"user_id": 2}`

---

### 4.4 Tasks (`/api/tasks/`)

#### `GET /api/tasks/list.php`
Retrieve tasks based on role permissions and filters.
- **Access**: Authenticated (Supervisors see all; Interns see only their assigned tasks)
- **Query Params**: `status`, `priority`, `category`, `intern_id`, `search`

#### `POST /api/tasks/create.php`
Assign a new task to an intern.
- **Access**: Supervisor only
- **Request Body**:
  ```json
  {
    "title": "Build RESTful API Service",
    "description": "Implement authentication endpoints using PHP PDO.",
    "instructions": "1. Configure PDO\n2. Hash with BCRYPT\n3. Return JSON",
    "expected_outcome": "Fully working API tested with Postman",
    "assigned_to": 2,
    "category": "Backend Development",
    "priority": "high",
    "start_date": "2026-08-25",
    "due_date": "2026-09-05"
  }
  ```

#### `GET /api/tasks/view.php?id={id}`
Get task details, submissions history, and discussion thread.
- **Access**: Authenticated (Supervisor or Assigned Intern)

#### `POST /api/tasks/update.php`
Update task title, description, dates, priority, or status.
- **Access**: Supervisor only

#### `POST /api/tasks/update-progress.php`
Update task progress percentage (0 - 100%).
- **Access**: Assigned Intern or Supervisor
- **Request Body**: `{"task_id": 1, "progress": 75, "description": "Implemented PDO wrappers"}`

#### `POST /api/tasks/delete.php`
Permanently remove a task and its associated records.
- **Access**: Supervisor only
- **Request Body**: `{"id": 1}`

---

### 4.5 Submissions & Reviews (`/api/submissions/`)

#### `GET /api/submissions/list.php`
List submissions.
- **Access**: Authenticated (Supervisors see all; Interns see only their own)

#### `POST /api/submissions/create.php`
Submit task deliverables. Accepts `multipart/form-data` with files and GitHub URL.
- **Access**: Intern only
- **Form Data Fields**:
  - `task_id`: `1` (integer)
  - `progress_percentage`: `85` (integer)
  - `github_url`: `https://github.com/geletakorma/weather-app` (string, optional)
  - `description`: `Submission notes detailing changes made.` (string, required)
  - `files[]`: Binary file uploads (PNG, JPG, PDF, ZIP, SQL, max 10MB each)

#### `GET /api/submissions/view.php?id={id}`
Get submission details with download links and feedback.
- **Access**: Supervisor or Submitting Intern

#### `POST /api/submissions/review.php`
Supervisor evaluates a submission (Approve or Request Revision).
- **Access**: Supervisor only
- **Request Body**:
  ```json
  {
    "submission_id": 3,
    "action": "approve",
    "feedback": "Code structure is clean and well-documented. Approved!",
    "rating": 5
  }
  ```

---

### 4.6 Comments & Messages (`/api/comments/`)

#### `GET /api/comments/list.php?task_id={id}`
Retrieve discussion comments for a task.
- **Access**: Supervisor or Assigned Intern

#### `POST /api/comments/create.php`
Post a message or technical comment to a task discussion channel.
- **Access**: Supervisor or Assigned Intern
- **Request Body**:
  ```json
  {
    "task_id": 1,
    "comment": "Can I use prepared statements for the login query?"
  }
  ```

---

### 4.7 Feedback (`/api/feedback/`)

#### `GET /api/feedback/list.php`
List supervisor feedback entries.
- **Access**: Authenticated

#### `POST /api/feedback/create.php`
Add direct evaluation feedback on a task.
- **Access**: Supervisor only

---

### 4.8 Notifications (`/api/notifications/`)

#### `GET /api/notifications/list.php`
Retrieve notification feed for current user.
- **Access**: Authenticated

#### `POST /api/notifications/mark-read.php`
Mark a single notification as read.
- **Access**: Authenticated
- **Request Body**: `{"id": 5}`

#### `POST /api/notifications/mark-all-read.php`
Mark all unread notifications as read.
- **Access**: Authenticated
- **Request Body**: `{}`

---

### 4.9 Reports & Analytics (`/api/reports/`)

#### `GET /api/reports/stats.php`
System-wide metrics and intern performance breakdown.
- **Access**: Supervisor only
- **Query Params**: `intern_id`, `start_date`, `end_date`

---

### 4.10 Secure File Streaming (`/api/files/`)

#### `GET /api/files/download.php?id={file_id}`
Download deliverable file. Verifies authentication and authorization before streaming bytes with appropriate `Content-Type` headers.
- **Access**: Authenticated (Supervisor or Submitting Intern)

---

## 5. HTTP Status Codes

| Code | Meaning |
|---|---|
| `200 OK` | Request succeeded with JSON response payload. |
| `400 Bad Request` | Missing required parameters or invalid validation format. |
| `401 Unauthorized` | User is not logged in or session has expired. |
| `403 Forbidden` | User does not have the required role or access permissions. |
| `404 Not Found` | Requested resource (user, task, submission, file) does not exist. |
| `405 Method Not Allowed` | Incorrect HTTP method used (e.g. GET instead of POST). |
| `429 Too Many Requests` | Rate limit exceeded (e.g. 5 failed logins). |
| `500 Internal Error` | Database connection error or server execution failure. |
