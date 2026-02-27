# User Authentication & Management System - Implementation Guide

## 📁 File Structure

```
sambungkata/
├── index.php              # Login page (NEW)
├── request_account.php    # Account request page (NEW)
├── app.php                # Main app with auth check (NEW)
├── admin_dashboard.php    # Admin dashboard (CREATE THIS)
├── auth.php               # Authentication class (NEW)
├── auth_api.php           # Auth API endpoints (NEW)
├── api.php                # Main word search API (EXISTING - update)
├── index_original.php     # Original word search UI (RENAME)
└── data/                  # Auto-created JSON storage
    ├── users.json
    ├── sessions.json
    ├── account_requests.json
    └── reports.json
```

## 🔐 Default Admin Credentials

```
Username: admin
Password: admin123
```

**⚠️ IMPORTANT:** Change these credentials immediately after first login!

## 📋 Features Implemented

### 1. Authentication System (auth.php)
- User login/logout with session management
- Password hashing (bcrypt)
- Session validation and expiration (24 hours)
- Role-based access control (Admin vs User)

### 2. Account Request System
- Users can submit account requests
- Admin can approve/reject requests
- Email notification ready (can be extended)

### 3. User Management (Admin Only)
- View all users
- Create new users
- Delete users
- Activate/deactivate users

### 4. Reporting System
- Users can report incorrect/missing words
- Admin can view, review, and resolve reports
- Status tracking (pending → reviewed → resolved)

### 5. Dashboard Statistics (Admin)
- Total users, active users
- Pending account requests
- Pending/resolved reports

## 🚀 Setup Instructions

1. **First Time Setup:**
   ```bash
   # Navigate to project directory
   cd C:\Users\Administrator\Desktop\sambungkata
   
   # Start PHP server
   php -S localhost:8000
   ```

2. **Access the Application:**
   - Login page: http://localhost:8000/
   - Default admin: admin / admin123

3. **Data Storage:**
   - All data is stored in JSON files in `/data/` directory
   - Directory is auto-created on first run
   - No MySQL required!

## 📊 API Endpoints

### Authentication
| Endpoint | Method | Description |
|----------|--------|-------------|
| `auth_api.php?action=login` | POST | Login user |
| `auth_api.php?action=logout` | POST | Logout user |
| `auth_api.php?action=check` | GET | Check login status |

### User Management (Admin Only)
| Endpoint | Method | Description |
|----------|--------|-------------|
| `auth_api.php?action=users` | GET | Get all users |
| `auth_api.php?action=create_user` | POST | Create user |
| `auth_api.php?action=delete_user` | POST | Delete user |
| `auth_api.php?action=toggle_user` | POST | Toggle user status |

### Account Requests
| Endpoint | Method | Description |
|----------|--------|-------------|
| `auth_api.php?action=request_account` | POST | Submit request |
| `auth_api.php?action=requests` | GET | Get all requests (Admin) |
| `auth_api.php?action=approve_request` | POST | Approve request (Admin) |
| `auth_api.php?action=reject_request` | POST | Reject request (Admin) |

### Reports
| Endpoint | Method | Description |
|----------|--------|-------------|
| `auth_api.php?action=submit_report` | POST | Submit report |
| `auth_api.php?action=reports` | GET | Get all reports (Admin) |
| `auth_api.php?action=update_report` | POST | Update report (Admin) |

### Dashboard
| Endpoint | Method | Description |
|----------|--------|-------------|
| `auth_api.php?action=dashboard` | GET | Get stats (Admin) |

## 🔒 Security Features

1. **Password Hashing**: bcrypt with PHP's `password_hash()`
2. **Session Management**: Secure session IDs (32-byte hex)
3. **Role-Based Access**: Middleware checks for admin routes
4. **Input Sanitization**: All inputs trimmed and validated
5. **JSON File Locking**: `LOCK_EX` for concurrent access

## 🎨 UI Components to Create

### Admin Dashboard (admin_dashboard.php)
Should include:
- Statistics cards (users, requests, reports)
- User management table
- Account requests list
- Reports viewer
- Quick actions

### User App
- Word search interface (from original index.php)
- Report button/modal
- User profile
- Logout button

## 📝 Next Steps

1. **Create admin_dashboard.php** with:
   - Dashboard statistics
   - User management UI
   - Request management
   - Report viewer

2. **Integrate word search** into app.php for regular users

3. **Add report modal** to the word search interface

4. **Test all flows**:
   - Login → App → Logout
   - Request Account → Admin Approval → Login
   - Submit Report → Admin Review → Resolve

## 🐛 Troubleshooting

**Issue: "Empty response" error**
- Check that `/data/` directory is writable
- Ensure PHP has write permissions

**Issue: Login doesn't work**
- Check browser console for errors
- Verify auth_api.php is accessible
- Clear browser cookies

**Issue: Admin dashboard not loading**
- Check user role in users.json
- Ensure session is valid

## 📞 Support

For issues or questions, check:
1. Browser console for JavaScript errors
2. PHP error logs
3. JSON files in `/data/` for corruption
