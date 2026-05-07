# 📊 StaySafe Hub - Database Setup Guide

## Quick Setup (3 Steps)

### Step 1: Start XAMPP
1. Open **XAMPP Control Panel**
2. Start **Apache** (click Start button)
3. Start **MySQL** (click Start button)
4. Wait until both show "Running" status (green)

### Step 2: Import Database
1. Click **"Admin"** button next to MySQL in XAMPP
   - OR go to: `http://localhost/phpmyadmin/`
2. Click **"Import"** tab at the top
3. Click **"Choose File"** button
4. Navigate to your project folder: `C:\xampp\htdocs\cyber security\database\`
5. Select **`setup.sql`**
6. Click **"Go"** button at the bottom
7. Wait for success message

### Step 3: Verify Setup
After import, you should see:
- ✅ Database `staysafe_hub` created
- ✅ 7 tables created
- ✅ Test data inserted

Click on `staysafe_hub` in the left sidebar to see all tables.

---

## 🧪 Test Accounts

After setup, you can login with these accounts:

### Admin Account
- **Email**: `admin@staysafe.com`
- **Password**: `Test@123`
- **Role**: Admin

### User Account
- **Email**: `user@staysafe.com`
- **Password**: `Test@123`
- **Role**: User

### Another User
- **Email**: `john@example.com`
- **Password**: `Test@123`
- **Role**: User

---

## 📋 What's Included

### Test Data:
- ✅ 3 test users (1 admin, 2 regular users)
- ✅ 4 educational articles (phishing, OTP, job scams, WhatsApp)
- ✅ 4 video links
- ✅ 3 security alerts
- ✅ 3 sample fraud reports

---

## 🔧 Troubleshooting

### Problem: "Database already exists" error
**Solution**: 
1. In phpMyAdmin, click on `staysafe_hub` in left sidebar
2. Click "Operations" tab
3. Scroll down and click "Drop the database (DROP)"
4. Confirm, then re-import `setup.sql`

### Problem: "Access denied" error
**Solution**: 
1. Check if MySQL is running in XAMPP
2. Default credentials should be:
   - Username: `root`
   - Password: (empty)

### Problem: Import fails
**Solution**:
1. Make sure you selected the correct file: `database/setup.sql`
2. Check file size limit in phpMyAdmin (should be at least 2MB)
3. Try importing `database/schema.sql` first, then add data manually

---

## 🚀 Next Steps

After database setup is complete:
1. Create `.env` file from `.env.example`
2. Update database credentials if needed
3. Test the login page with test accounts
4. Start using the platform!

---

## 📞 Need Help?

If you encounter any issues:
1. Check XAMPP error logs: `C:\xampp\mysql\data\mysql_error.log`
2. Verify MySQL is running (green in XAMPP)
3. Make sure port 3306 is not blocked by firewall
