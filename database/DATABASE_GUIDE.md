# Railway.app MySQL Database Guide

## 📋 Schema Analysis

### Data Structure
The `indolist_1.0.0.txt` file contains **112,630 Indonesian words** in a simple newline-delimited format:
- One word/phrase per line
- Supports special characters (ā, ī, ū, etc.)
- Includes compound words and phrases with spaces/hyphens

### Table Design: `indolist_words`

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT UNSIGNED AUTO_INCREMENT | Primary key, unique identifier |
| `word` | VARCHAR(255) NOT NULL | The Indonesian word/phrase |
| `word_length` | INT UNSIGNED (GENERATED) | Computed character length (stored) |
| `first_letter` | CHAR(1) (GENERATED) | First letter for quick filtering (stored) |
| `created_at` | TIMESTAMP | Record creation timestamp |

### Indexes for Optimized Performance

| Index | Type | Purpose |
|-------|------|---------|
| `unique_word` | UNIQUE | Prevents duplicate words |
| `idx_word` | BTREE | General word lookups |
| `idx_word_length` | BTREE | Filter by word length |
| `idx_first_letter` | BTREE | Quick first-letter filtering |
| `idx_word_prefix_3` | Prefix (3 chars) | Fast prefix searches |
| `idx_word_prefix_5` | Prefix (5 chars) | Fast prefix searches |

### Configuration
- **Engine**: InnoDB (transaction support, foreign keys)
- **Charset**: utf8mb4 (full Unicode support)
- **Collation**: utf8mb4_unicode_ci (case-insensitive, accent-aware)

---

## 📁 Generated Files

```
database/
├── indolist_schema.sql    (2.3 MB) - Complete schema + all 112,630 INSERT statements
├── db_connect.php         - PHP PDO connection example
└── DATABASE_GUIDE.md      - This file
```

---

## 🚀 Import Guide for Railway.app

### Option 1: Railway CLI (Recommended)

```bash
# 1. Install Railway CLI (if not already installed)
npm install -g @railway/cli

# 2. Login to Railway
railway login

# 3. Link to your project
railway link

# 4. Add MySQL database
railway add mysql

# 5. Import the SQL file
railway run mysql -h $MYSQLHOST -P $MYSQLPORT -u $MYSQLUSER -p$MYSQLPASSWORD $MYSQLDATABASE < database/indolist_schema.sql
```

### Option 2: phpMyAdmin (Web Interface)

1. **Deploy MySQL on Railway**
   - Go to your Railway project
   - Click "New" → "Database" → "MySQL"
   - Wait for deployment to complete

2. **Get Connection Details**
   - Click on the MySQL service
   - Go to "Variables" tab
   - Note: `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`

3. **Access phpMyAdmin**
   - Railway provides a web interface (check "Generate Domain" on MySQL service)
   - Or connect via external phpMyAdmin installation

4. **Import SQL File**
   - Click "Import" tab
   - Choose file: `database/indolist_schema.sql`
   - Click "Go"
   - Wait for import to complete (~30-60 seconds)

### Option 3: MySQL CLI (Direct Connection)

```bash
# Connect to Railway MySQL
mysql -h <MYSQLHOST> -P <MYSQLPORT> -u <MYSQLUSER> -p<MYSQLPASSWORD> <MYSQLDATABASE>

# Import the SQL file
source /path/to/indolist_schema.sql;

# Or use pipe
mysql -h <MYSQLHOST> -P <MYSQLPORT> -u <MYSQLUSER> -p<MYSQLPASSWORD> <MYSQLDATABASE> < database/indolist_schema.sql
```

### Option 4: HeidiSQL / MySQL Workbench

1. **Create New Connection**
   - Host: `MYSQLHOST` (from Railway variables)
   - Port: `MYSQLPORT` (usually 3306)
   - Username: `MYSQLUSER`
   - Password: `MYSQLPASSWORD`
   - Database: `MYSQLDATABASE`

2. **Import SQL File**
   - Open query browser
   - Load `database/indolist_schema.sql`
   - Execute (F5)

---

## 🔧 PHP Integration

### Environment Variables (Railway Auto-Provides)

```env
MYSQLHOST=mysql.railway.internal
MYSQLPORT=3306
MYSQLUSER=root
MYSQLPASSWORD=your_auto_generated_password
MYSQLDATABASE=railway
```

### Basic Connection Example

```php
<?php
// db.php
$host = getenv('MYSQLHOST');
$port = getenv('MYSQLPORT');
$user = getenv('MYSQLUSER');
$pass = getenv('MYSQLPASSWORD');
$db   = getenv('MYSQLDATABASE');

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
?>
```

### Search Function Example

```php
<?php
function searchWords($pdo, $prefix = '', $suffix = '', $limit = 100) {
    $sql = "SELECT word FROM indolist_words WHERE 1=1";
    $params = [];
    
    if ($prefix !== '') {
        $sql .= " AND word LIKE :prefix";
        $params[':prefix'] = $prefix . '%';
    }
    
    if ($suffix !== '') {
        $sql .= " AND word LIKE :suffix";
        $params[':suffix'] = '%' . $suffix;
    }
    
    $sql .= " LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Usage
$words = searchWords($pdo, 'ber', 'kan', 50);
print_r($words);
?>
```

---

## ✅ Verification

After importing, verify the data:

```sql
-- Count total words (should be 112,630)
SELECT COUNT(*) as total_words FROM indolist_words;

-- Sample words
SELECT * FROM indolist_words LIMIT 10;

-- Words starting with 'ber'
SELECT word FROM indolist_words WHERE word LIKE 'ber%' LIMIT 10;

-- Words ending with 'kan'
SELECT word FROM indolist_words WHERE word LIKE '%kan' LIMIT 10;

-- Word length statistics
SELECT 
    MIN(word_length) as min_len,
    MAX(word_length) as max_len,
    AVG(word_length) as avg_len
FROM indolist_words;
```

---

## ⚡ Performance Optimization

### Query Examples

```sql
-- Fast prefix search (uses idx_word_prefix_5)
SELECT word FROM indolist_words 
WHERE word LIKE 'ber%' 
ORDER BY word_length 
LIMIT 100;

-- Fast suffix search (full scan, but optimized)
SELECT word FROM indolist_words 
WHERE word LIKE '%kan' 
LIMIT 100;

-- Combined search
SELECT word FROM indolist_words 
WHERE word LIKE 'pe%' AND word LIKE '%an'
LIMIT 100;

-- Filter by first letter (uses idx_first_letter)
SELECT word FROM indolist_words 
WHERE first_letter = 'a'
ORDER BY word_length
LIMIT 50;
```

### Recommended Indexes for Production

The schema already includes optimized indexes. For heavy workloads, consider:

```sql
-- Composite index for common prefix+length queries
CREATE INDEX idx_prefix_length ON indolist_words (word(5), word_length);

-- Full-text search (alternative approach)
ALTER TABLE indolist_words ADD FULLTEXT INDEX ft_word (word);
```

---

## 🔒 Security Notes

1. **SQL Injection**: Always use prepared statements (see examples)
2. **Connection Security**: Railway MySQL is internal-only by default
3. **Credentials**: Never commit `.env` files with database credentials
4. **SSL**: Enable SSL for production connections if exposed externally

---

## 📊 Database Statistics

| Metric | Value |
|--------|-------|
| Total Words | 112,630 |
| SQL File Size | ~2.3 MB |
| Estimated DB Size | ~5-8 MB |
| Import Time | ~30-60 seconds |
| MySQL Version | 8.0+ |

---

## 🛠 Troubleshooting

### Import Fails with "Packet Too Large"
```sql
-- Increase max_allowed_packet in MySQL config
SET GLOBAL max_allowed_packet = 67108864; -- 64MB
```

### Character Encoding Issues
```sql
-- Ensure proper charset
SET NAMES utf8mb4;
ALTER TABLE indolist_words CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Connection Timeout
- Railway MySQL may need public access enabled
- Add your IP to allowlist in Railway dashboard
- Or use Railway's internal network

---

## 📞 Support

For issues with Railway MySQL:
- Railway Docs: https://docs.railway.app/databases/mysql
- Railway Discord: https://discord.gg/railway

For issues with this schema:
- Check the SQL file is complete (ends with `SET autocommit = 1;`)
- Verify all 112,630 words imported: `SELECT COUNT(*) FROM indolist_words;`

---

**Generated**: 2026-02-27  
**Schema Version**: 1.0  
**Word List Version**: indolist_1.0.0
