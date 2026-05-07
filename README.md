# StaySafe Hub Platform

A professional 3D cyber safety education and scam detection platform built with PHP, MySQL, and modern frontend technologies.

## Features

- 🎨 **3D Interactive UI** - Dark theme with neon accents and glassmorphism effects
- 🔍 **Scam Detection** - Real-time message analysis with risk scoring (0-100)
- 🌐 **Multi-Language** - Support for English, Hindi, and Kannada
- 🔐 **Secure Authentication** - Role-based access (User/Admin) with bcrypt hashing
- 📚 **Learning Modules** - Educational content about cyber threats
- 🤖 **AI Chatbot** - Interactive cyber safety guidance
- 📊 **User Dashboard** - Personalized security status and analytics
- ⚡ **Real-Time Alerts** - Live security threat notifications
- 🛡️ **Fraud Reporting** - Submit and track scam reports with screenshots

## Requirements

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache 2.4+ or Nginx 1.18+
- Composer (for dependency management)
- Modern web browser with JavaScript enabled

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/yourusername/staysafe-hub.git
cd staysafe-hub
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` and configure your database credentials and other settings:

```env
DB_HOST=localhost
DB_NAME=staysafe_hub
DB_USER=your_username
DB_PASS=your_password
```

### 4. Create Database

```bash
mysql -u your_username -p
```

```sql
CREATE DATABASE staysafe_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Import Database Schema

```bash
mysql -u your_username -p staysafe_hub < database/schema.sql
```

### 6. Seed Initial Data (Optional)

```bash
mysql -u your_username -p staysafe_hub < database/seed.sql
```

### 7. Set Permissions

```bash
chmod 755 uploads/
chmod 755 logs/
chmod 755 backups/
```

### 8. Configure Web Server

#### Apache

Create a virtual host configuration:

```apache
<VirtualHost *:80>
    ServerName staysafe-hub.local
    DocumentRoot /path/to/staysafe-hub/frontend
    
    <Directory /path/to/staysafe-hub/frontend>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/staysafe-hub-error.log
    CustomLog ${APACHE_LOG_DIR}/staysafe-hub-access.log combined
</VirtualHost>
```

#### Nginx

Create a server block configuration:

```nginx
server {
    listen 80;
    server_name staysafe-hub.local;
    root /path/to/staysafe-hub/frontend;
    index index.html index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    location ~ /\.ht {
        deny all;
    }
}
```

### 9. Access the Platform

Open your browser and navigate to:
- **Frontend**: http://staysafe-hub.local
- **Admin Panel**: http://staysafe-hub.local/admin

Default admin credentials (change after first login):
- Email: admin@staysafe-hub.local
- Password: Admin@123

## Development

### Running Tests

```bash
# Run all tests
composer test

# Run with coverage report
composer test:coverage

# Run specific test suite
./vendor/bin/phpunit --testsuite Unit
./vendor/bin/phpunit --testsuite Properties
./vendor/bin/phpunit --testsuite Integration
```

### Static Analysis

```bash
# PHPStan
composer analyse

# Psalm
composer psalm
```

### Database Backup

```bash
# Manual backup
mysqldump -u your_username -p staysafe_hub > backups/backup_$(date +%Y%m%d_%H%M%S).sql

# Automated daily backups (configure in cron)
0 2 * * * /path/to/backup-script.sh
```

## Project Structure

```
staysafe-hub/
├── backend/           # PHP backend code
│   ├── Controllers/   # API controllers
│   ├── Models/        # Data models
│   ├── Services/      # Business logic
│   └── Utils/         # Utility classes
├── frontend/          # HTML, CSS, JavaScript
│   ├── css/          # Stylesheets
│   ├── js/           # JavaScript files
│   ├── pages/        # HTML pages
│   └── assets/       # Images, fonts, etc.
├── database/          # Database schema and migrations
├── tests/             # Test files
│   ├── Unit/         # Unit tests
│   ├── Properties/   # Property-based tests
│   └── Integration/  # Integration tests
├── translations/      # Language files (en.json, hi.json, kn.json)
├── uploads/           # User uploaded files
├── config/            # Configuration files
└── logs/              # Application logs
```

## Security

- All passwords are hashed using bcrypt
- CSRF protection on all state-changing forms
- Input sanitization to prevent SQL injection and XSS
- File upload validation (type and size)
- Session timeout after 30 minutes of inactivity
- HTTPS enforcement for production

## Performance

- Page load time: < 2 seconds
- Scam analysis: < 1 second
- Animation completion: < 500ms
- Database query optimization with indexes
- Lazy loading for below-the-fold content

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Chrome Mobile)

## License

This project is proprietary software. All rights reserved.

## Support

For issues, questions, or contributions, please contact:
- Email: support@staysafe-hub.local
- Documentation: https://docs.staysafe-hub.local

## Acknowledgments

- Three.js for 3D rendering
- PHPUnit for testing framework
- MySQL for database management
