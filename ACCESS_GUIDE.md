# 🚀 Sambung Kata - Access Guide

## ✅ Server Status
**Server is running at:** http://localhost:8000

---

## 🔐 Access URLs

### For Everyone (Login Page)
```
http://localhost:8000/
```
This is the main entry point. Both Admin and Regular Users start here.

---

## 👑 Admin Access

### Step 1: Login
1. Go to: **http://localhost:8000/**
2. Click **"Request Account"** if you don't have an account
3. Or login with default admin credentials:

```
Username: admin
Password: admin123
```

### Step 2: Access Dashboard
After logging in as admin, you'll automatically be redirected to the **Admin Dashboard** at:
```
http://localhost:8000/app.php
```

### Admin Features:
- ✅ View all users
- ✅ Create new users
- ✅ Delete/deactivate users
- ✅ Review account requests (Approve/Reject)
- ✅ View user reports
- ✅ Mark reports as resolved
- ✅ Dashboard statistics

---

## 👤 Regular User Access

### Step 1: Request Account
1. Go to: **http://localhost:8000/**
2. Click **"Request Account"**
3. Fill in the form:
   - Desired username
   - Email address
   - Reason for request
4. Submit and wait for admin approval

### Step 2: Login (After Approval)
1. Go to: **http://localhost:8000/**
2. Login with credentials provided by admin
3. You'll be redirected to the **User App** at:
```
http://localhost:8000/app.php
```

### User Features:
- ✅ Search words by prefix/suffix
- ✅ View search results
- ✅ Submit word reports (incorrect/missing words)
- ✅ View own profile

---

## 🔄 Testing Both Perspectives

### Test as Admin:
1. Open: http://localhost:8000/
2. Login: `admin` / `admin123`
3. You'll see the Admin Dashboard with:
   - Statistics cards
   - Users tab
   - Request Akun tab
   - Reports tab
   - Buat User tab

### Test as User:
**Option A - Create a test user (as Admin):**
1. Login as admin
2. Go to "Buat User" tab
3. Create a new user (e.g., `testuser` / `test@test.com` / `password123`)
4. Logout
5. Login with the new user credentials

**Option B - Request account:**
1. Go to http://localhost:8000/request_account.php
2. Submit a request
3. Login as admin and approve it
4. Logout and login with the new account

---

## 📋 Quick Reference

| Feature | URL | Access |
|---------|-----|--------|
| Login | http://localhost:8000/ | Everyone |
| Request Account | http://localhost:8000/request_account.php | Everyone |
| Main App | http://localhost:8000/app.php | Logged-in users |
| Admin Dashboard | http://localhost:8000/app.php | Admin only |

---

## 🛠️ Troubleshooting

### Server Not Starting?
```bash
cd C:\Users\Administrator\Desktop\sambungkata
php -S localhost:8000
```

### Can't Login?
- Check that `data/users.json` exists
- Default admin is auto-created on first run
- Clear browser cookies and try again

### Page Shows White/Error?
- Check PHP error logs
- Ensure `data/` folder is writable
- Check browser console for JavaScript errors

---

## 📊 Data Files Location
All data is stored in: `C:\Users\Administrator\Desktop\sambungkata\data\`

- `users.json` - User accounts
- `sessions.json` - Active sessions
- `account_requests.json` - Pending requests
- `reports.json` - User reports

---

## 🎨 Design Notes
The interface has been redesigned with a **minimalist white aesthetic**:
- Clean, airy layout
- White color palette with subtle grays
- Elegant typography (Inter + Playfair Display)
- Subtle shadows and borders
- Modern, professional look
