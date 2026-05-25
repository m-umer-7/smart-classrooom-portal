# Smart Classroom Portal

A complete professional web-based Classroom Management + LMS + Student Portal system built with PHP 8+, MySQL, and Bootstrap 5.

## 🚀 Features

### Role-Based Access Control (RBAC)
- **Admin**: Full system control, user management, analytics, reports
- **Teacher**: Manage classes, attendance, assignments, quizzes, grading
- **Student**: View classes, submit assignments, take quizzes, check grades

### Core Modules
1. **Authentication System** - Login, registration, password reset, email verification
2. **Dashboard System** - Role-specific dashboards with analytics
3. **Classroom Management** - Create classes, generate codes, manage enrollments
4. **Attendance Management** - Subject-wise tracking, reports, export
5. **Assignment Management** - Create, submit, grade assignments
6. **Quiz System** - MCQ, True/False, auto-grading, timer
7. **Exam & Grading** - GPA calculator, grade sheets, analytics
8. **Timetable System** - Weekly schedules, room allocation
9. **Notes & Resources** - File uploads, download tracking
10. **Notification System** - Deadlines, reminders, announcements
11. **Analytics** - Charts, graphs, performance metrics
12. **Admin Panel** - User management, system monitoring, audit logs

## 📁 Project Structure

```
project-root/
├── app/
│   ├── controllers/      # Request handlers
│   ├── models/          # Database operations
│   ├── middleware/      # Authentication guards
│   ├── helpers/         # Utility functions
│   └── views/           # UI templates
├── config/              # Configuration files
├── database/            # SQL schema
├── public/
│   ├── assets/
│   ├── uploads/
│   ├── css/
│   └── js/
├── routes/              # API routes
├── storage/             # Temporary files
├── logs/                # Application logs
└── index.php            # Entry point
```

## 🔧 Installation

### Prerequisites
- PHP 8.0+
- MySQL 8.0+
- Apache/Nginx with mod_rewrite
- Composer (optional)

### Step 1: Clone Repository
```bash
git clone <repository-url>
cd smartclassroomportal
```

### Step 2: Configure Database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartclassroom_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 3: Import Database Schema
```bash
mysql -u root -p smartclassroom_db < database/schema.sql
```

### Step 4: Set Permissions
```bash
chmod -R 755 public/uploads
chmod -R 755 storage
chmod -R 755 logs
```

### Step 5: Configure Web Server

#### Apache
Ensure `.htaccess` is enabled and mod_rewrite is on.

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### Step 6: Access Application
Navigate to `http://your-domain.com`

## 🔐 Default Credentials

**Admin Account:**
- Email: `admin@smartclassroom.com`
- Password: `admin123`

> ⚠️ Change default credentials immediately after installation!

## 🛡️ Security Features

- Password hashing (bcrypt)
- CSRF token protection
- SQL injection prevention (PDO prepared statements)
- XSS sanitization
- Role-based access control
- Session security
- File upload validation
- Rate limiting
- Activity logging

## 📱 Responsive Design

- Mobile-friendly interface
- Bootstrap 5 components
- Dark/Light mode toggle
- Touch-optimized controls

## 🎨 Technologies Used

### Frontend
- HTML5, CSS3, JavaScript ES6
- Bootstrap 5
- Chart.js (analytics)
- SweetAlert2 (alerts)
- Font Awesome (icons)

### Backend
- PHP 8+ (OOP, MVC)
- MySQL 8+
- PDO (database abstraction)
- RESTful API architecture

## 📊 Database Tables

- users
- departments
- classes
- enrollments
- attendance
- assignments
- submissions
- quizzes
- quiz_questions
- quiz_attempts
- exams
- results
- timetables
- notifications
- activity_logs

## 🔌 API Endpoints

```
POST   /api/login
POST   /api/register
GET    /api/classes
POST   /api/classes/join
GET    /api/attendance
POST   /api/attendance/mark
GET    /api/assignments
POST   /api/assignments/submit
GET    /api/quizzes
POST   /api/quizzes/attempt
```

## 🚀 Development Phases

- ✅ Phase 1: Project Architecture Setup
- ✅ Phase 2: Authentication System
- ✅ Phase 3: Dashboard UI (Current)
- ⏳ Phase 4: Classroom Module
- ⏳ Phase 5: Attendance System
- ⏳ Phase 6: Assignment + Quiz System
- ⏳ Phase 7: Exam + Analytics
- ⏳ Phase 8: Deployment

## 📝 License

MIT License - See LICENSE file for details

## 👥 Support

For issues and feature requests, please open an issue on GitHub.

---

**Version:** 1.0.0  
**Last Updated:** 2024
