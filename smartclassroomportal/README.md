# Smart Classroom Portal

A complete professional web-based Classroom Management + LMS + Student Portal system inspired by Google Classroom and university ERP systems.

## 📋 Features

### User Roles
- **Admin**: Full system control, user management, analytics, system settings
- **Teacher**: Manage classes, attendance, assignments, quizzes, grading
- **Student**: Access classes, submit assignments, view grades, attendance

### Core Modules
1. **Authentication System** - Login, Registration, Password Reset, Email Verification
2. **Dashboard System** - Role-based dashboards with analytics
3. **Classroom Management** - Create/join classes, manage enrollments
4. **Attendance Management** - Mark/view attendance, reports
5. **Assignment Management** - Create, submit, grade assignments
6. **Quiz System** - MCQ/True-False quizzes with auto-grading
7. **Exam & Grading** - Exams, results, GPA calculation
8. **Timetable System** - Weekly schedules
9. **Resource Management** - Upload/download notes and materials
10. **Notification System** - Alerts and announcements
11. **Analytics** - Charts and performance metrics
12. **Admin Panel** - User management, system settings, audit logs

## 🛠️ Tech Stack

### Frontend
- HTML5, CSS3, JavaScript ES6
- Bootstrap 5
- Chart.js
- SweetAlert2
- Font Awesome

### Backend
- PHP 8+ (OOP, MVC Architecture)
- PDO Prepared Statements
- REST API structure

### Database
- MySQL 8+

## 📁 Project Structure

```
smartclassroomportal/
├── app/
│   ├── controllers/      # Application controllers
│   ├── models/          # Database models
│   ├── middleware/      # Authentication middleware
│   ├── helpers/         # Helper functions
│   ├── services/        # Business logic services
│   └── views/           # View templates
│       ├── auth/        # Authentication views
│       ├── admin/       # Admin panel views
│       ├── teacher/     # Teacher views
│       └── student/     # Student views
├── config/              # Configuration files
├── database/            # Database schema and migrations
├── public/
│   ├── assets/          # CSS, JS, images
│   └── uploads/         # User uploaded files
├── routes/              # Route definitions
├── storage/             # Session files, cache
├── logs/                # Application logs
└── index.php            # Entry point
```

## 🚀 Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (optional)

### Step 1: Clone/Download
```bash
cd /workspace/smartclassroomportal
```

### Step 2: Database Setup
1. Create a MySQL database named `smartclassroom`
2. Import the schema:
```bash
mysql -u root -p smartclassroom < database/schema.sql
```

### Step 3: Configure Database
Edit `config/database.php`:
```php
return [
    'host' => 'localhost',
    'database' => 'smartclassroom',
    'username' => 'your_username',
    'password' => 'your_password',
    // ...
];
```

### Step 4: Set Permissions
```bash
chmod -R 755 storage/
chmod -R 755 logs/
chmod -R 755 public/uploads/
```

### Step 5: Access Application
Navigate to `http://localhost/smartclassroomportal` in your browser.

## 👤 Default Credentials

**Admin Account:**
- Email: `admin@smartclassroom.com`
- Password: `admin123`

## 🔒 Security Features

- ✅ Password hashing (bcrypt)
- ✅ CSRF protection
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ XSS sanitization
- ✅ Role-based access control (RBAC)
- ✅ Session security
- ✅ Rate limiting
- ✅ File upload validation
- ✅ Activity logging
- ✅ Secure password reset

## 📊 Database Tables

- `users` - User accounts
- `departments` - Academic departments
- `classes` - Course/classrooms
- `enrollments` - Student-class relationships
- `attendance` - Attendance records
- `assignments` - Assignment details
- `submissions` - Assignment submissions
- `quizzes` - Quiz definitions
- `quiz_questions` - Quiz questions
- `quiz_attempts` - Quiz attempt records
- `exams` - Exam information
- `results` - Exam results
- `timetables` - Class schedules
- `resources` - Learning materials
- `announcements` - Class announcements
- `notifications` - User notifications
- `activity_logs` - System activity log
- `system_settings` - Configuration settings
- `password_resets` - Password reset tokens

## 🎯 Key Security Rules

### Student Restrictions
Students CANNOT:
- Edit or mark attendance
- Change grades
- Create quizzes or assignments
- Access admin/teacher panels
- Modify other students' data
- Submit after deadline (unless allowed)

### Teacher Restrictions
Teachers CANNOT:
- Access admin settings
- Modify system configuration
- Edit classes not assigned to them
- Delete admin accounts

### Admin Capabilities
Admin CAN:
- Manage all users and roles
- Configure system settings
- View all analytics and logs
- Approve/suspend users

## 📱 Responsive Design

The application is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones

## 🔧 Configuration

### Environment Variables
Create a `.env` file in the root directory:
```
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost/smartclassroomportal

DB_HOST=localhost
DB_DATABASE=smartclassroom
DB_USERNAME=root
DB_PASSWORD=

SESSION_TIMEOUT=7200
MAX_FILE_UPLOAD_MB=10
```

## 📖 API Endpoints

(To be implemented in Phase 2)

```
POST   /api/login
POST   /api/logout
GET    /api/user
GET    /api/classes
POST   /api/classes
GET    /api/attendance
POST   /api/attendance
...
```

## 🧪 Testing

### Test Accounts
Create test accounts for each role:

1. **Teacher Account**: Register with teacher email
2. **Student Account**: Register normally (default role: student)

## 📝 Development Phases

- ✅ **Phase 1**: Project architecture setup
- ✅ **Phase 2**: Authentication system
- 🔄 **Phase 3**: Dashboard UI (In Progress)
- ⏳ **Phase 4**: Classroom module
- ⏳ **Phase 5**: Attendance system
- ⏳ **Phase 6**: Assignment + Quiz system
- ⏳ **Phase 7**: Exam + Analytics
- ⏳ **Phase 8**: Deployment

## 🐛 Troubleshooting

### Database Connection Failed
- Check database credentials in `config/database.php`
- Ensure MySQL service is running
- Verify database exists

### Permission Denied
```bash
chmod -R 755 storage/ logs/ public/uploads/
chown -R www-data:www-data storage/ logs/ public/uploads/
```

### Session Issues
- Check session directory permissions
- Verify PHP session configuration

## 📄 License

This project is open-source and available for educational purposes.

## 👨‍💻 Support

For issues and questions:
- Check the documentation
- Review error logs in `logs/` directory
- Contact system administrator

---

**Version**: 1.0.0  
**Last Updated**: 2024  
**Status**: Development
