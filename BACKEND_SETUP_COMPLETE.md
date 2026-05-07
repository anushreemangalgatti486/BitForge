# 🎉 Backend Setup - Complete Guide

## ✅ What I Just Created For You

### 1. **Database Setup Files**
- `database/setup.sql` - Complete database with test data
- `DATABASE_SETUP_GUIDE.md` - Step-by-step instructions

### 2. **Configuration Files**
- `.env` - Environment configuration (database credentials)
- `backend/bootstrap.php` - Autoloader and environment loader

### 3. **Test Data Included**
- 3 test user accounts (1 admin, 2 users)
- 4 educational articles
- 4 video links
- 3 security alerts
- 3 sample fraud reports

---

## 🚀 Quick Start (Follow These Steps)

### Step 1: Import Database (2 minutes)

1. **Open XAMPP Control Panel**
   - Start **Apache** and **MySQL**

2. **Open phpMyAdmin**
   - Click "Admin" next to MySQL in XAMPP
   - OR go to: `http://localhost/phpmyadmin/`

3. **Import the database**
   - Click **"Import"** tab
   - Click **"Choose File"**
   - Select: `C:\xampp\htdocs\cyber security\database\setup.sql`
   - Click **"Go"**
   - Wait for success message ✅

### Step 2: Test Login Page (1 minute)

1. **Go to login page**:
   ```
   http://localhost/cyber%20security/frontend/login.html
   ```

2. **Try logging in with test account**:
   - Email: `user@staysafe.com`
   - Password: `Test@123`
   - Role: User

3. **If login works** ✅ - Backend is connected!
4. **If login fails** ❌ - Check the troubleshooting section below

---

## 🧪 Test Accounts

### Admin Account
```
Email: admin@staysafe.com
Password: Test@123
Role: Admin
```

### User Account
```
Email: user@staysafe.com
Password: Test@123
Role: User
```

### Another User
```
Email: john@example.com
Password: Test@123
Role: User
```

---

## 📋 What's Working Now

After database setup, these features should work:

### ✅ Authentication Pages
- **Login**: `frontend/login.html`
- **Register**: `frontend/register.html`
- **Logout**: Session management

### ✅ Scam Detector
- **Detector Page**: `frontend/detector.html`
- Real-time message analysis
- Risk score calculation
- Keyword highlighting

### ✅ Report System
- **Report Page**: `frontend/report.html`
- Submit fraud reports
- File upload (screenshots)
- Database storage

### ✅ Learning Module
- **Learn Page**: `frontend/learn.html`
- View articles from database
- Watch videos
- Multi-language support

### ✅ Dashboard
- **User Dashboard**: `frontend/dashboard.html`
- View security alerts
- See your reports
- Activity metrics

### ✅ Admin Panel
- **Admin Dashboard**: `frontend/dashboard.html` (when logged in as admin)
- Manage articles and videos
- View all reports
- Create security alerts

---

## 🔧 Backend Architecture

### API Endpoints (Already Implemented)

#### Authentication
- `POST /backend/api/auth.php?action=register`
- `POST /backend/api/auth.php?action=login`
- `POST /backend/api/auth.php?action=logout`

#### Scam Detection
- `POST /backend/api/scam.php?action=analyze`

#### Reports
- `POST /backend/api/reports.php?action=submit`
- `GET /backend/api/reports.php?action=getUserReports&userId={id}`
- `GET /backend/api/reports.php?action=getAllReports` (admin only)

#### Content
- `GET /backend/api/content.php?action=getArticles&category={category}`
- `GET /backend/api/content.php?action=getVideos&category={category}`
- `POST /backend/api/content.php?action=addArticle` (admin only)
- `POST /backend/api/content.php?action=addVideo` (admin only)

#### Alerts
- `GET /backend/api/alerts.php?action=getRecent&limit={limit}`
- `POST /backend/api/alerts.php?action=create` (admin only)

---

## 🐛 Troubleshooting

### Problem: Login doesn't work
**Check:**
1. Is MySQL running in XAMPP? (should show "Running")
2. Did you import `setup.sql` successfully?
3. Check browser console for errors (F12)
4. Check if database `staysafe_hub` exists in phpMyAdmin

**Solution:**
- Re-import `database/setup.sql`
- Clear browser cache (Ctrl + Shift + Delete)
- Check `.env` file has correct database credentials

### Problem: "Database connection failed"
**Check:**
1. MySQL is running in XAMPP
2. Database name is `staysafe_hub`
3. Username is `root`
4. Password is empty (default XAMPP)

**Solution:**
- Open `.env` file
- Verify these lines:
  ```
  DB_HOST=localhost
  DB_NAME=staysafe_hub
  DB_USER=root
  DB_PASS=
  ```

### Problem: "Class not found" errors
**Solution:**
- Make sure `backend/bootstrap.php` exists
- Check that API files include bootstrap:
  ```php
  require_once __DIR__ . '/../bootstrap.php';
  ```

### Problem: API returns empty response
**Check:**
1. Open browser console (F12) → Network tab
2. Look for API request
3. Check response status code

**Solution:**
- Check PHP error logs: `C:\xampp\php\logs\php_error_log`
- Enable error display in `.env`:
  ```
  APP_DEBUG=true
  ```

---

## 📊 Database Structure

### Tables Created:
1. **users** - User accounts (admin, regular users)
2. **sessions** - Active user sessions
3. **fraud_reports** - Submitted scam reports
4. **articles** - Educational content
5. **videos** - Video links
6. **security_alerts** - Real-time threat alerts
7. **user_preferences** - Language and notification settings

---

## 🎯 Next Steps

Now that backend is set up, you can:

1. **Test each page** with real data
2. **Customize content** (add more articles, videos, alerts)
3. **Add more features** (if needed)
4. **Deploy to production** (when ready)

---

## 📞 Need Help?

If something doesn't work:
1. Check XAMPP logs
2. Check browser console (F12)
3. Verify database was imported correctly
4. Make sure all test accounts work

**Let me know which page you want to test first, and I'll help you verify it's working!** 🚀
