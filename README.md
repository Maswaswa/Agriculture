# Climate-Smart Agriculture Advisory System

A digital platform designed to help smallholder farmers make better farming decisions in the face of climate change by providing personalized, weather-based agricultural recommendations.

## Features

- **Weather Intelligence**: Real-time weather data and 7-day forecasts specific to farm locations
- **Smart Advisories**: Personalized recommendations for irrigation, fertilization, and pest control
- **Farm Management**: Complete farm profile management with GPS coordinates and crop tracking
- **Community Forum**: Discussion boards for farmers to share knowledge and experiences
- **User Management**: Role-based access control for farmers, extension officers, and administrators
- **Admin Panel**: Comprehensive dashboard for system management and analytics
- **Multi-Language Support**: English, Swahili, and Luganda
- **Security**: CSRF protection, input validation, rate limiting, and audit logging

## Technology Stack

- **Backend**: Pure PHP (no frameworks)
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3 (mobile-first), Vanilla JavaScript
- **Weather API**: OpenWeatherMap
- **Caching**: File-based (Redis-ready architecture)

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or MariaDB 10.3 or higher
- Apache or Nginx web server
- cURL extension for PHP
- GD extension for PHP (for image processing)

## Installation

### 1. Clone the Repository

```bash
cd C:\Users\PRO\CascadeProjects\climate-smart-agriculture
```

### 2. Configure Environment

Copy the example environment file and configure your settings:

```bash
cp .env.example .env
```

Edit `.env` and configure the following:

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=climate_smart_agriculture
DB_USER=root
DB_PASS=your_password
DB_CHARSET=utf8mb4

# Weather API Configuration
OPENWEATHER_API_KEY=your_openweathermap_api_key
OPENWEATHER_API_URL=https://api.openweathermap.org/data/2.5

# Email Configuration
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_app_password
SMTP_FROM=noreply@climatesmart.local
SMTP_FROM_NAME=Climate-Smart Agriculture

# Application Configuration
APP_NAME=Climate-Smart Agriculture Advisory System
APP_URL=http://localhost/climate-smart-agriculture
APP_ENV=development
DEBUG=true
```

### 3. Create Database

Import the database schema:

```bash
mysql -u root -p < config/schema.sql
```

Or use phpMyAdmin to import `config/schema.sql`

### 4. Set File Permissions

Ensure the following directories are writable:

```bash
chmod 755 logs
chmod 755 uploads
chmod 755 logs/cache
```

On Windows, these permissions should already be set correctly.

### 5. Configure Web Server

#### Apache

Create a virtual host configuration or use the existing setup. Ensure `.htaccess` is enabled.

#### Nginx

Add the following configuration:

```nginx
server {
    listen 80;
    server_name localhost;
    root C:/Users/PRO/CascadeProjects/climate-smart-agriculture/public;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 6. Get OpenWeatherMap API Key

1. Sign up at https://openweathermap.org/api
2. Get your free API key
3. Add it to your `.env` file

## Setup Cron Jobs

Configure the following cron jobs for automated tasks:

### Weather Fetch (Every 6 hours)

```bash
0 */6 * * * php C:/Users/PRO/CascadeProjects/climate-smart-agriculture/scripts/fetch_weather.php
```

### Advisory Generation (Every 12 hours)

```bash
0 */12 * * * php C:/Users/PRO/CascadeProjects/climate-smart-agriculture/scripts/generate_advisories.php
```

### Cleanup (Daily)

```bash
0 2 * * * php C:/Users/PRO/CascadeProjects/climate-smart-agriculture/scripts/cleanup.php
```

On Windows, use Task Scheduler to run these scripts.

## Project Structure

```
climate-smart-agriculture/
├── assets/
│   ├── css/
│   │   └── style.css          # Main stylesheet
│   ├── js/
│   │   └── main.js            # Main JavaScript file
│   └── images/                # Static images
├── config/
│   ├── config.php             # Application configuration
│   └── schema.sql             # Database schema
├── includes/
│   ├── Database.php           # Database connection class
│   ├── Security.php           # Security functions
│   ├── Session.php            # Session management
│   ├── Cache.php              # Caching system
│   ├── WeatherAPI.php         # Weather API integration
│   ├── AdvisoryEngine.php     # Advisory generation logic
│   ├── header.php             # Header template
│   └── footer.php             # Footer template
├── logs/                      # Log files
├── public/                    # Public web files
│   ├── index.php              # Home page
│   ├── about.php              # About page
│   ├── register.php           # User registration
│   ├── login.php              # User login
│   ├── logout.php             # User logout
│   ├── dashboard.php          # User dashboard
│   ├── farms.php              # Farm management
│   ├── advisories.php         # Advisory display
│   ├── profile.php            # User profile
│   ├── community.php          # Community forum
│   └── admin.php              # Admin panel
├── scripts/                   # Cron job scripts
│   ├── fetch_weather.php       # Weather fetch script
│   ├── generate_advisories.php # Advisory generation script
│   └── cleanup.php            # Cleanup script
├── uploads/                   # User uploaded files
├── .env                       # Environment configuration
└── README.md                  # This file
```

## User Roles

- **farmer**: Regular farmer users
- **extension_officer**: Agricultural extension workers
- **admin**: System administrators
- **cooperative_admin**: Farm cooperative administrators
- **agribusiness**: Agri-business representatives
- **researcher**: Research institution members

## Security Features

- CSRF protection on all forms
- Password hashing using PHP's password_hash()
- Rate limiting on login and registration
- Input validation and sanitization
- SQL injection prevention via PDO prepared statements
- XSS protection via output sanitization
- Security headers (CSP, HSTS, X-Frame-Options)
- Audit logging for sensitive actions
- Session management with timeout and regeneration

## Advisory Engine

The advisory engine generates recommendations based on:

- **Crop Growth Stage**: Calculated from planting date and crop type
- **Weather Conditions**: Current weather and 7-day forecast
- **Soil Data**: pH levels and nutrient information
- **Pest Risk Models**: Weather-based pest outbreak predictions
- **Irrigation Needs**: Based on rainfall and crop water requirements
- **Fertilizer Recommendations**: Based on soil nutrient levels and crop stage

### Supported Crops

- Maize
- Rice
- Cassava
- Beans
- Wheat
- Sorghum
- Millet
- Potatoes
- Tomatoes

## Development

### Running Locally

1. Start your local web server (Apache/Nginx)
2. Ensure MySQL is running
3. Navigate to `http://localhost/climate-smart-agriculture`
4. Register a new account to get started

### Debug Mode

Set `DEBUG=true` in `.env` to enable error reporting and detailed logging.

### Logs

Check the following log files for debugging:

- `logs/database.log` - Database errors
- `logs/security.log` - Security events
- `logs/weather_api.log` - Weather API errors
- `logs/cron_weather.log` - Weather fetch cron logs
- `logs/cron_advisories.log` - Advisory generation cron logs
- `logs/cron_cleanup.log` - Cleanup cron logs

## Deployment

### Production Checklist

- [ ] Set `APP_ENV=production` in `.env`
- [ ] Set `DEBUG=false` in `.env`
- [ ] Use strong database passwords
- [ ] Configure SSL/HTTPS
- [ ] Set up proper file permissions
- [ ] Configure cron jobs
- [ ] Set up database backups
- [ ] Configure email settings
- [ ] Add valid OpenWeatherMap API key
- [ ] Test all functionality
- [ ] Monitor logs for errors

### Backup Strategy

- Daily database backups
- Backup uploads directory
- Keep `.env` file secure
- Store backups off-site

## Support

For issues, questions, or contributions, please contact:

- Email: support@climatesmart.local
- Phone: +254 700 000 000

## License

This project is proprietary software. All rights reserved.

## Acknowledgments

- Weather data provided by OpenWeatherMap
- Built for smallholder farmers in Africa
- Supporting climate-smart agriculture initiatives
