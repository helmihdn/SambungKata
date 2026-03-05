# Sambung Kata - Indonesian Word Game

A fast, responsive PHP-based word search game for Indonesian language enthusiasts. Search for words by prefix and suffix from a database of 112,000+ Indonesian words.

## Features

- 🔍 **Dual Search Bar**: Search by prefix (awalan) and suffix (akhiran) simultaneously
- 📱 **Responsive Design**: Mobile-friendly UI using Tailwind CSS
- ✓ **Word Tracking**: Mark words as used during your session
- 🔄 **Reset Functionality**: Clear all selections and start fresh
- 📊 **Live Statistics**: Real-time count of total and found words
- ⚡ **Fast Performance**: Cached word list with lazy loading
- 🎨 **Modern UI**: Beautiful gradient design with smooth animations
- ✏️ **Word Management**: Add, edit, and delete custom words directly from the UI
- 🎯 **Bulk Delete**: Select multiple words and delete them in one action
- 🚀 **No Login Required**: Instant access - just open and play!

## Requirements

- PHP 7.4 or higher
- Web server (Apache, Nginx, or PHP built-in server)

## Quick Start

### Option 1: PHP Built-in Server (Fastest)

```bash
# Navigate to the project directory
cd C:\Users\Administrator\Desktop\sambungkata

# Start the PHP built-in server
php -S localhost:8000
```

Then open your browser and visit: `http://localhost:8000`

### Option 2: XAMPP/WAMP

1. Copy the project files to your `htdocs` (XAMPP) or `www` (WAMP) folder
2. Start Apache server
3. Visit `http://localhost/sambungkata`

### Option 3: Production Server

1. Upload all files to your web server
2. Ensure the web server has write permissions for the `cache/` and `database/` directories
3. Configure database connection in `database/config.php`
4. Import the SQL schema to your MySQL database
5. Access via your domain

## File Structure

```
sambungkata/
├── index.php           # Main entry point - game interface
├── app.php             # Alternative game interface
├── api.php             # Backend API for word searches
├── api_classes.php     # Core classes for word management
├── indolist_1.0.0.txt  # Word database (112,609 words)
├── prd.md              # Product requirements document
├── README.md           # This file
├── test_backend.php    # Test suite
└── database/           # Database files
    ├── config.php                    # Database connection config
    ├── indolist_schema_revised.sql   # SQL schema to import
    └── DATABASE_GUIDE.md             # Database setup guide
└── cache/              # Auto-generated cache directory
    ├── words_index.json
    └── custom_words.json
```

## Usage

### Basic Search

1. **Prefix Search**: Type in the "Awalan (Prefix)" field to find words starting with specific letters
   - Example: `ber` → finds: bermain, berjalan, bekerja, etc.

2. **Suffix Search**: Type in the "Akhiran (Suffix)" field to find words ending with specific letters
   - Example: `kan` → finds: makan, lakukan, berikan, etc.

3. **Combined Search**: Use both fields together for precise results
   - Example: Prefix `pe` + Suffix `an` → finds: pekerjaan, permainan, perjalanan, etc.

### Word Management

- **Copy Word**: Click any word card to copy it to clipboard
- **Reset Game**: Click "Reset Kata" to clear all used words
- **Clear Search**: Click "Bersihkan" to reset search fields only

### Keyboard Shortcuts

- `Esc`: Clear search fields

## API Endpoints

The `api.php` provides the following endpoints:

### GET /api.php?action=list
Returns all words in the database (with optional prefix/suffix filters).

```json
{
  "success": true,
  "words": ["berjalan", "bermain", ...],
  "count": 100,
  "total": 112652,
  "excluded_count": 0,
  "filters": {
    "prefix": "ber",
    "suffix": ""
  }
}
```

### GET /api.php?action=search&prefix=ber&suffix=kan
Search words by prefix and/or suffix.

```json
{
  "success": true,
  "words": ["bermainkan", "berkorbankan", ...],
  "count": 50,
  "total": 112652,
  "excluded_count": 0
}
```

### POST /api.php?action=exclude
Add word(s) to session exclusion list.

```json
// Single word
{"word": "makan"}

// Multiple words
{"words": ["makan", "minum", "tidur"]}

// Response
{
  "success": true,
  "added": 1,
  "total_excluded": 1
}
```

### POST /api.php?action=unexclude
Remove word from exclusion list.

```json
{"word": "makan"}
```

### POST /api.php?action=reset
Clear all excluded words (session reset).

```json
{
  "success": true,
  "total_excluded": 0
}
```

### GET /api.php?action=excluded
Get all excluded words.

### GET /api.php?action=random&count=10
Returns random words from the database.

### GET /api.php?action=stats
Returns word database statistics.

### GET /api.php?action=health
Health check endpoint.

## Word Management System

The application includes a complete Word Management System that allows you to extend the database with custom words.

### API Endpoints for Word Management

#### GET /api.php?action=custom_words
Get all custom words.

```json
{
  "success": true,
  "words": ["customword", "anotherword"],
  "count": 2
}
```

#### POST /api.php?action=add_word
Add a new custom word.

```json
{"word": "mynewword"}
```

#### POST /api.php?action=update_word
Update an existing custom word.

```json
{
  "original_word": "oldword",
  "word": "newword"
}
```

#### POST /api.php?action=delete_word
Delete a custom word.

```json
{"word": "wordtodelete"}
```

#### POST /api.php?action=bulk_delete
Delete multiple custom words.

```json
{"words": ["word1", "word2", "word3"]}
```

**Response:**
```json
{
  "success": true,
  "deleted": ["word1", "word2", "word3"],
  "deleted_count": 3,
  "total_custom": 10
}
```

## Testing

Run the comprehensive test suite:

```bash
# CLI mode
php test_backend.php

# Browser mode
http://localhost/sambungkata/test_backend.php
```

## Customization

### Change Color Theme

Edit the Tailwind CSS classes in `index.php`:
- Primary color: Change `slate` to `blue`, `purple`, `green`, etc.
- Gradient: Modify the background gradient in the body class

### Adjust Grid Size

Modify the grid classes in the JavaScript `searchWords` function:
```javascript
// Change col count for different screen sizes
grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6
```

### Change Cache Duration

Edit `CACHE_DURATION` in `api.php` (default: 3600 seconds = 1 hour):
```php
define('CACHE_DURATION', 3600); // 1 hour cache
```

## Performance Notes

- **First Load**: The word list is cached on first request (~2-3 seconds)
- **Subsequent Loads**: Cached data loads instantly (<100ms)
- **Search**: Debounced search with 300ms delay for smooth typing
- **Memory Limit**: Set to 256M for optimal performance

## Browser Compatibility

- Chrome/Edge (recommended)
- Firefox
- Safari
- Opera

Mobile browsers (iOS Safari, Chrome Mobile) are fully supported.

## License

This project is open source and available for educational purposes.

## Word Database

The word list (`indolist_1.0.0.txt`) contains 112,652 Indonesian words.
Source: KBBI (Kamus Besar Bahasa Indonesia) derived word list.

---

**Happy Word Hunting! 🎯**
