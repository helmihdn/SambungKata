# InfinityFree Database Setup Guide

## 📋 Database Credentials (InfinityFree)

| Setting | Value |
|---------|-------|
| **Host Name** | `sql305.infinityfree.com` |
| **Database Name** | `if0_41268719_indolist_words` |
| **Username** | `if0_41268719` |
| **Password** | Your vPanel Password |
| **Table Name** | `indolist_words` |

---

## 🚀 Setup Instructions

### Step 1: Access vPanel

1. Log in to your InfinityFree account at `https://app.infinityfree.com`
2. Select your domain
3. Click on **vPanel** or **Control Panel**

### Step 2: Create MySQL Database

1. In vPanel, find **MySQL Databases** section
2. Click **Create Database** or **New Database**
3. Enter database name: `indolist_words`
   - InfinityFree will prefix it automatically: `if0_41268719_indolist_words`
4. Note your database credentials:
   - **MySQL Hostname**: `sql305.infinityfree.com` (or shown in vPanel)
   - **MySQL Username**: `if0_41268719` (same as account username)
   - **MySQL Password**: Same as your vPanel password

### Step 3: Import SQL Schema

**Option A: Via phpMyAdmin (Recommended)**

1. In vPanel, click **phpMyAdmin** under MySQL Databases
2. Select your database (`if0_41268719_indolist_words`) from the left sidebar
3. Click **Import** tab
4. Click **Choose File**
5. Select: `database/indolist_schema_revised.sql`
6. Click **Go**
7. Wait for completion (may take 1-2 minutes on free hosting)

**Option B: Via MySQL Command (if available)**

```bash
mysql -h sql305.infinityfree.com -u if0_41268719 -p if0_41268719_indolist_words < indolist_schema_revised.sql
```

### Step 4: Configure Connection

The database configuration is already set in `database/config.php`:

```php
define('DB_HOST', 'sql305.infinityfree.com');
define('DB_NAME', 'if0_41268719_indolist_words');
define('DB_USER', 'if0_41268719');
define('DB_PASS', '');  // Will use your vPanel password
```

**⚠️ IMPORTANT:** Update the password in `config.php`:

```php
define('DB_PASS', 'your_vpanel_password_here');
```

### Step 5: Test Connection

1. Upload all files to your InfinityFree account via FTP or File Manager
2. Access the test script in your browser:
   ```
   http://yourdomain.com/database/test_connection.php
   ```
3. You should see a JSON response like:
   ```json
   {
       "success": true,
       "status": "connected",
       "host": "sql305.infinityfree.com",
       "database": "if0_41268719_indolist_words",
       "total_words": 112609,
       "message": "Database connection successful!"
   }
   ```

### Step 6: Delete Test File

**⚠️ SECURITY:** After confirming the connection works, delete `test_connection.php`!

---

## 🔧 Troubleshooting

### "Connection refused" or "Can't connect to MySQL server"

1. **Check credentials**: Verify host, username, password in `config.php`
2. **Wait for propagation**: New databases may take 5-10 minutes to activate
3. **Check MySQL hostname**: InfinityFree may use different hosts (sql300-sql310)

### "Access denied for user"

1. **Verify password**: Ensure you're using your vPanel password
2. **Check username format**: Must include `if0_` prefix
3. **Database not created**: Ensure database exists in vPanel

### "Unknown database"

1. **Create database first**: Use vPanel to create the database
2. **Check database name**: Must include `if0_` prefix exactly

### Import fails or times out

InfinityFree has limitations on free accounts:

1. **Split the SQL file**: Use a tool to split into smaller batches
2. **Import via phpMyAdmin**: More reliable than command line
3. **Import during off-peak**: Try early morning or late night
4. **Consider upgrade**: Free accounts have resource limits

### "Got error 28 from storage engine" (No space)

InfinityFree free accounts have limited disk space:

1. **Check disk quota**: vPanel → Disk Usage
2. **Delete unnecessary files**: Remove unused files from `htdocs`
3. **Optimize table**: In phpMyAdmin, run:
   ```sql
   OPTIMIZE TABLE indolist_words;
   ```

---

## 📊 Verify Import

After import, verify in phpMyAdmin:

```sql
-- Should return 112609
SELECT COUNT(*) AS total_words FROM indolist_words;

-- Sample words
SELECT * FROM indolist_words LIMIT 10;

-- Check table size
SHOW TABLE STATUS LIKE 'indolist_words';
```

---

## 🔒 Security Best Practices

### 1. Protect config.php

Add to `.htaccess` in database folder:
```apache
<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>
```

### 2. Use FTP Securely

- Use SFTP if available
- Never share FTP credentials
- Change password periodically

### 3. Limit Database Access

In phpMyAdmin, ensure only your username has access:
```sql
SHOW GRANTS FOR 'if0_41268719'@'%';
```

### 4. Delete Test Files

After setup, delete:
- `database/test_connection.php`
- Any other test/debug files

---

## 📁 File Structure (Upload to InfinityFree)

```
htdocs/  (or your domain's root folder)
├── index.php
├── app.php
├── api.php
├── api_classes.php
├── indolist_1.0.0.txt
├── test_backend.php
├── README.md
├── cache/
│   ├── words_index.json
│   └── custom_words.json
└── database/
    ├── config.php              ← Upload this
    ├── indolist_schema_revised.sql  ← Import via phpMyAdmin
    └── DATABASE_GUIDE.md       ← Reference only
```

---

## ⚙️ InfinityFree Limitations (Free Account)

| Resource | Limit |
|----------|-------|
| Disk Space | 5 GB |
| Bandwidth | Unlimited (fair use) |
| MySQL Databases | 400 |
| PHP Memory | Limited |
| Execution Time | 30 seconds |
| File Upload Size | ~10 MB |

**Tips:**
- The SQL file is ~2.2 MB, well within limits
- Import may take longer on free hosting
- Consider importing during off-peak hours

---

## 📞 Support

**InfinityFree Support:**
- Forum: `https://forum.infinityfree.com`
- Knowledge Base: `https://infinityfree.net/support`

**For this project:**
- Check `database/config.php` for connection settings
- Run `database/test_connection.php` to diagnose issues

---

## ✅ Quick Checklist

- [ ] Created database in InfinityFree vPanel
- [ ] Noted MySQL credentials (host, username, password)
- [ ] Updated `database/config.php` with correct password
- [ ] Imported `indolist_schema_revised.sql` via phpMyAdmin
- [ ] Tested connection with `test_connection.php`
- [ ] Verified word count (112,609 words)
- [ ] Deleted `test_connection.php` after testing
- [ ] Protected `config.php` with .htaccess

---

**Database Name:** `if0_41268719_indolist_words`  
**SQL File:** `database/indolist_schema_revised.sql`  
**Config File:** `database/config.php`
