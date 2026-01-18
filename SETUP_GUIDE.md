# 🚗 Vehicle Emission Assessment System - Full Stack Setup

## 📋 Overview

This is an **enterprise-grade, full-stack web application** for vehicle emission assessment combining:
- **PHP Backend** for web interface, user management, and data persistence
- **Python ML Service** for accurate CO₂ emission predictions
- **MySQL Database** for scalable multi-user operations
- **Bootstrap UI** for professional, responsive design

---

## 🛠️ System Requirements

### Minimum Requirements
- **PHP 7.4+** (with MySQLi extension)
- **Python 3.8+** (with scikit-learn, Flask)
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Apache/Nginx** web server
- **4GB RAM**
- **500MB disk space**

### Recommended
- **PHP 8.1+**
- **Python 3.10+**
- **MySQL 8.0+**
- **8GB+ RAM**
- **2GB disk space**

---

## 📦 Installation Steps

### Step 1: Prerequisites Installation

#### macOS
```bash
# Install Homebrew (if not installed)
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# Install required packages
brew install php mysql python3

# Install Python packages
pip3 install flask pandas scikit-learn numpy scipy
```

#### Ubuntu/Debian
```bash
# Update package manager
sudo apt update

# Install PHP and Apache
sudo apt install php php-mysql php-cli apache2 libapache2-mod-php

# Install MySQL
sudo apt install mysql-server

# Install Python
sudo apt install python3 python3-pip

# Install Python packages
pip3 install flask pandas scikit-learn numpy scipy
```

#### Windows
1. Download and install [XAMPP](https://www.apachefriends.org/) (includes Apache, PHP, MySQL)
2. Download and install [Python](https://www.python.org/downloads/)
3. Install Python packages:
```bash
pip install flask pandas scikit-learn numpy scipy
```

---

### Step 2: Database Setup

#### Option A: MySQL Command Line
```bash
# Start MySQL service
mysql -u root -p

# Execute schema
mysql -u root -p < /path/to/php_app/database_schema.sql

# Verify installation
mysql -u root -p -e "USE emission_assessment; SHOW TABLES;"
```

#### Option B: Using MySQL Workbench
1. Open MySQL Workbench
2. Go to File → Open SQL Script
3. Select `database_schema.sql`
4. Click "Execute All" (lightning icon)

#### Option C: Using phpMyAdmin
1. Open phpMyAdmin (usually at http://localhost/phpmyadmin)
2. Click "New" database
3. Name: `emission_assessment`
4. Go to "Import" tab
5. Upload `database_schema.sql`
6. Click "Go"

---

### Step 3: Configure PHP Application

#### 1. Update Database Credentials
```bash
# Edit configuration file
nano php_app/config/config.php
```

Change these lines:
```php
define('DB_HOST', 'localhost');       // Your MySQL host
define('DB_USER', 'root');            // Your MySQL user
define('DB_PASS', 'your_password');   // YOUR PASSWORD HERE!
define('DB_NAME', 'emission_assessment');
```

#### 2. Update Paths (if needed)
```php
define('ML_API_URL', 'http://localhost:5000');  // Python API endpoint
define('APP_ROOT', dirname(__DIR__));           // Set correctly for your installation
```

#### 3. Create Required Directories
```bash
mkdir -p php_app/uploads
mkdir -p php_app/reports
mkdir -p php_app/logs

# Set proper permissions
chmod 755 php_app/uploads
chmod 755 php_app/reports
chmod 755 php_app/logs
```

---

### Step 4: Start Python ML Service

```bash
# Navigate to project directory
cd /path/to/vehicle_emission_project

# Ensure dataset exists
ls -la data/CO2\ Emissions_Canada.csv

# Start Flask API server
python3 ml_api.py
```

**Expected Output:**
```
 * Running on http://127.0.0.1:5000
 * Debug mode: off
```

**Keep this terminal window open!** The PHP application needs it running.

---

### Step 5: Start Web Server

#### Option A: Using Built-in PHP Server (Development)
```bash
cd php_app
php -S localhost:8080
```

Access at: **http://localhost:8080**

#### Option B: Using Apache (Production)
```bash
# For macOS with Homebrew
brew services start apache2

# For Ubuntu
sudo systemctl start apache2

# Create Apache config (usually in /etc/apache2/sites-available/)
# Point DocumentRoot to your php_app directory
```

#### Option C: Using XAMPP
1. Start Apache from XAMPP Control Panel
2. Copy `php_app` to `C:\xampp\htdocs\` (Windows) or equivalent
3. Access at: **http://localhost/php_app**

---

### Step 6: Initial Login

1. Open browser to application URL (http://localhost:8080)
2. You'll be redirected to login page
3. **Default Admin Credentials:**
   - **Username:** `admin`
   - **Password:** `admin123`

⚠️ **IMPORTANT:** Change the default password immediately after first login!

---

## 🔐 Security Setup (Post-Installation)

### 1. Change Admin Password
1. Login with admin credentials
2. Go to Settings → Account
3. Change password to something secure

### 2. Create Secure Database User
```sql
-- Create new MySQL user (instead of using root)
CREATE USER 'emission_user'@'localhost' IDENTIFIED BY 'strong_password_123';
GRANT ALL PRIVILEGES ON emission_assessment.* TO 'emission_user'@'localhost';
FLUSH PRIVILEGES;

-- Update config.php to use this user instead of root
```

### 3. SSL/HTTPS Setup (Production)
```bash
# If using Apache with Let's Encrypt
sudo apt install certbot python3-certbot-apache
sudo certbot --apache
```

### 4. Enable Security Headers
Add to your Apache `.htaccess` or web server config:
```apache
# Security Headers
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Strict-Transport-Security "max-age=31536000"
```

---

## 📊 Testing the System

### Test 1: Verify Database Connection
```bash
# From command line
php -r "require 'php_app/classes/Database.php'; new Database(); echo 'DB OK';"
```

### Test 2: Verify ML API
```bash
# Test Python ML API
curl -X POST http://localhost:5000/api/predict \
  -H "Content-Type: application/json" \
  -d '{
    "engine_size": 2.0,
    "cylinders": 4,
    "fuel_city": 9.5,
    "fuel_hwy": 6.5,
    "fuel_comb": 8.0,
    "model": "Random Forest"
  }'
```

Expected Response:
```json
{
  "success": true,
  "prediction": 192.45,
  "risk_category": "Low",
  "confidence": 0.95,
  "rf_prediction": 192.45,
  "lr_prediction": 188.32
}
```

### Test 3: Verify Web Application
1. Navigate to http://localhost:8080
2. Try registering a new account
3. Create an assessment test
4. Verify data appears in database

---

## 📁 Directory Structure

```
vehicle_emission_project/
├── php_app/                          # PHP Web Application
│   ├── index.php                     # Main entry point
│   ├── config/
│   │   └── config.php                # Configuration file (EDIT THIS)
│   ├── classes/
│   │   ├── Database.php              # Database operations
│   │   ├── Auth.php                  # Authentication & sessions
│   │   └── AssessmentTest.php        # Test management
│   ├── pages/
│   │   ├── login.php                 # Login/registration page
│   │   ├── dashboard.php             # Main dashboard
│   │   ├── assessment.php            # Create assessments
│   │   ├── history.php               # Test history
│   │   ├── reports.php               # Report generation
│   │   ├── admin.php                 # Admin panel
│   │   └── ...                       # Other pages
│   ├── api/
│   │   ├── get_prediction.php        # AJAX endpoints
│   │   ├── save_test.php
│   │   └── ...
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   ├── uploads/                      # User uploads directory
│   ├── reports/                      # Generated reports
│   ├── logs/                         # Application logs
│   └── database_schema.sql           # Database initialization script
│
├── ml_api.py                         # Python ML Service (Flask)
├── src/
│   ├── app.py                        # Original Streamlit app
│   ├── emission_analysis.py
│   └── pages/
│
└── data/
    └── CO2 Emissions_Canada.csv      # Training dataset
```

---

## 🚀 Production Deployment

### Using Apache + HTTPS
```bash
# 1. Enable necessary Apache modules
sudo a2enmod rewrite
sudo a2enmod ssl
sudo a2enmod headers

# 2. Create virtual host config
sudo nano /etc/apache2/sites-available/emission.conf

# Add:
<VirtualHost *:443>
    ServerName emission.yourcompany.com
    DocumentRoot /var/www/emission_assessment/php_app
    
    <Directory /var/www/emission_assessment/php_app>
        AllowOverride All
        Require all granted
    </Directory>
    
    SSLEngine on
    SSLCertificateFile /path/to/cert.pem
    SSLCertificateKeyFile /path/to/key.pem
</VirtualHost>

# 3. Enable site
sudo a2ensite emission.conf

# 4. Test configuration
sudo apache2ctl configtest

# 5. Restart Apache
sudo systemctl restart apache2
```

### Using Nginx + PHP-FPM
```bash
# 1. Install Nginx and PHP-FPM
sudo apt install nginx php-fpm

# 2. Create Nginx server block
sudo nano /etc/nginx/sites-available/emission

# 3. Configure upstream PHP-FPM
upstream php_backend {
    server unix:/var/run/php/php8.1-fpm.sock;
}

# 4. Create server block pointing to php_app
server {
    listen 443 ssl;
    server_name emission.yourcompany.com;
    root /var/www/emission_assessment/php_app;
    
    location ~ \.php$ {
        fastcgi_pass php_backend;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}

# 5. Enable and restart
sudo ln -s /etc/nginx/sites-available/emission /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### Python ML Service with Gunicorn
```bash
# Install Gunicorn
pip install gunicorn

# Start with multiple workers
gunicorn -w 4 -b 0.0.0.0:5000 ml_api:app

# Or use systemd service
sudo nano /etc/systemd/system/emission-ml.service

# Add:
[Unit]
Description=Vehicle Emission ML Service
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/emission_assessment
ExecStart=/usr/bin/gunicorn -w 4 ml_api:app
Restart=always

[Install]
WantedBy=multi-user.target

# Enable and start
sudo systemctl enable emission-ml
sudo systemctl start emission-ml
```

---

## 🔍 Troubleshooting

### Issue: "Cannot connect to database"
**Solution:**
```bash
# Check MySQL is running
mysql -u root -p -e "SELECT 1"

# Check credentials in config.php
nano php_app/config/config.php

# Verify database exists
mysql -u root -p -e "SHOW DATABASES;"
```

### Issue: "ML API not responding"
**Solution:**
```bash
# Verify Python service is running
curl http://localhost:5000/api/health

# Check if port 5000 is in use
lsof -i :5000

# Restart Python service
# Ctrl+C to stop, then restart with: python3 ml_api.py
```

### Issue: "Permission denied" on uploads/reports
**Solution:**
```bash
# Fix directory permissions
chmod 755 php_app/uploads php_app/reports php_app/logs

# Set proper ownership (if using Apache)
sudo chown -R www-data:www-data php_app/uploads php_app/reports php_app/logs
```

### Issue: "Sessions not working"
**Solution:**
```bash
# Check PHP session directory permissions
ls -la /var/lib/php/sessions/

# Or set session save path in php_app/config/config.php
ini_set('session.save_path', '/path/to/writable/directory');
```

---

## 📖 User Roles & Permissions

### Admin (Role ID: 1)
- Full system access
- Manage users and roles
- View all tests and assessments
- Access audit logs
- System settings

### Engineer (Role ID: 2)
- Create and manage tests
- View own tests and shared tests
- Generate reports
- Manage vehicles
- Compliance review

### Intern (Role ID: 3)
- Create tests (limited)
- View own tests
- View shared tests
- Limited report access

---

## 🗄️ Database Backup & Recovery

### Backup Database
```bash
# Full backup
mysqldump -u root -p emission_assessment > backup_$(date +%Y%m%d).sql

# With compression
mysqldump -u root -p emission_assessment | gzip > backup_$(date +%Y%m%d).sql.gz
```

### Restore Database
```bash
# From SQL file
mysql -u root -p emission_assessment < backup_20240101.sql

# From compressed file
gunzip < backup_20240101.sql.gz | mysql -u root -p emission_assessment
```

---

## 📊 Performance Optimization

### MySQL Optimization
```sql
-- Add indexes for common queries
CREATE INDEX idx_user_date ON assessment_tests(user_id, created_at DESC);
CREATE INDEX idx_risk_date ON assessment_tests(risk_category, created_at DESC);

-- Enable query cache
SET GLOBAL query_cache_type = 1;
SET GLOBAL query_cache_size = 268435456;
```

### PHP Optimization
```php
// In config.php
ini_set('zlib.output_compression', 'On');
ini_set('max_execution_time', 300);
ini_set('memory_limit', '256M');
```

### Python ML Service Optimization
```python
# Increase workers in Gunicorn
gunicorn -w 8 -b 0.0.0.0:5000 --worker-class gthread ml_api:app
```

---

## 📞 Support & Documentation

### Useful Links
- [PHP Documentation](https://www.php.net/manual/)
- [Flask Documentation](https://flask.palletsprojects.com/)
- [Bootstrap Documentation](https://getbootstrap.com/docs/)
- [MySQL Documentation](https://dev.mysql.com/doc/)

### API Documentation
See `ml_api.py` for REST API endpoints and expected JSON format.

### Database Schema
See `database_schema.sql` for detailed table definitions and relationships.

---

## ✅ Post-Installation Checklist

- [ ] Database created and populated
- [ ] PHP configuration updated with correct credentials
- [ ] ML API service running on port 5000
- [ ] Web server running and accessible
- [ ] Admin user password changed
- [ ] Required directories have proper permissions
- [ ] Test login works
- [ ] Test assessment creation works
- [ ] Reports generate successfully
- [ ] SSL/HTTPS configured (production)
- [ ] Backups configured
- [ ] Monitoring/logging set up

---

**Version:** 2.0  
**Last Updated:** January 2026  
**Status:** Production Ready
