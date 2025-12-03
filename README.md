# Simple PHP Web Application Starter

## Introduction
Welcome to the Simple PHP Web Application Starter! This project is a minimal, easy-to-follow starting point for building a PHP web app with user authentication, a dashboard, and basic project/task screens. It's intended for learning and quick prototyping.

## Features
- User Registration and Login
- Email Verification
- Password Reset Functionality
- User Dashboard
- Profile Management
- Project CRUD screens
- Task CRUD screens
- Secure Session Handling
- CSRF Protection
- Basic Rate Limiting

## Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache or Nginx web server, or Docker
- Basic understanding of PHP and SQL

## Getting Started

### 1. Clone the Repository
```
git clone https://github.com/yourusername/simple-php-web-app.git
cd simple-php-web-app
```
## If you're going to use a local database and web server
### 2. Database Setup
1. Create a new MySQL database for your project.
2. Import the `schema.sql` file into your database:
   ```
   mysql -u your_username -p your_database_name < schema.sql
   ```

### 3. Configuration
1. Copy `config.example.php` to `config.php`:
   ```
   cp config.example.php config.php
   ```
2. Edit `config.php` and update the database connection details and other settings.

### 4. Web Server Configuration
Configure your web server to serve the application from the project directory. Make sure PHP is properly set up to handle `.php` files.

### 5. Run the Application
Open your web browser and navigate to the application URL (e.g., `http://localhost/simple-php-web-app`).


## Or, if you're going to use Docker
### 1. Run the full setup
   ```
    docker compose up -d --build
   ```
### 2. Navigate to [`http://localhost:8080`](http://localhost:8080) to see the application.

### 3. To connect to MySQL
   ```
    docker exec -it simple-php-db bash
    mysql -u simple_user -p
   ```
db password is "simple_password"




## Project Structure
```
Simple-PHP-Web-Application-Starter/
├── config.php
├── index.php
├── login.php
├── signup.php
├── verify.php
├── reset-password.php
├── dashboard.php
├── profile.php
├── projects.php
├── tasks.php
├── logout.php
├── README.md
├── Dockerfile
├── docker-compose.yml
├── composer.json
├── composer.lock
├── phpunit.xml
├── scripts/
│   └── run-tests.ps1
├── includes/
│   ├── functions.php
│   ├── csrf_functions.php
│   ├── rate_limit.php
│   ├── error_handler.php
│   ├── dashboard_functions.php
│   ├── skip_link.php
│   └── theme_head.php
├── css/
│   ├── style.css
│   └── accessibility.css
├── js/
│   ├── main.js
│   └── theme-switcher.js
├── db/
│   └── schema.sql
├── docker/
│   └── php/
│       ├── Dockerfile-test
│       └── xdebug.ini
├── tests/
│   ├── FunctionsTest.php
│   └── IncludesTest.php
└── logs/
```

Notes:
- The `includes/` directory contains small helper files and core application logic intended for demonstration and learning.
- `tests/` contains Pest/PHPUnit tests; tests are executed inside a Dockerized test image in this project.

## Learning and Extending
This starter kit is designed to be a learning tool. Here are some ways to extend and learn from it:

1. Study the code in each file to understand how different features are implemented.
2. Add new features like user roles, admin functionality, or additional dashboard widgets.
3. Improve the UI/UX using CSS and JavaScript.
4. Implement more advanced security features like two-factor authentication.
5. Create a RESTful API to interact with the application data.

## Advanced Features
For developers looking to build more complex applications, this starter kit also includes:

- CSRF protection for enhanced form security
- Rate limiting to prevent brute-force attacks
- Custom error handling and logging
- Prepared statements for database queries to prevent SQL injection
- Unit test suite with 100% coverage
- Pa11y accessibility tests
- Reactive, themed UI
- largely WCAG AA compliant pages

## Security Considerations
While this starter kit implements basic security measures, always ensure to:
- Keep PHP and all dependencies up to date
- Use HTTPS in production
- Implement proper input validation and sanitization
- Regularly audit your code for security vulnerabilities

## Contributing
Contributions are welcome! If you have improvements or bug fixes, please open a pull request.

## License
This project is open-source and available under the MIT License.

## Acknowledgments
- [PHP](https://www.php.net/) for the core programming language
- [MySQL](https://www.mysql.com/) for the database management system

Happy coding, and enjoy building your PHP web application!

## Testing

This project includes a small test suite that runs with Pest/PHPUnit inside a Docker CLI image (the `tests` service). Tests live in the `tests/` folder and coverage is collected with Xdebug.

Quick commands (PowerShell):

1. Build and start services (app + DB):
```powershell
docker compose up -d --build
```

2. Install test dependencies inside the test container (only needed once or when `composer.json` changes):
```powershell
docker compose run --rm tests composer install --no-interaction
```

3. Run the test suite with coverage (recommended):
```powershell
docker compose run --rm tests vendor/bin/pest --coverage
```

4. Convenience helper: on Windows you can run the included PowerShell script which executes the same commands:
```powershell
.\scripts\run-tests.ps1
```

Implementation notes:
- The `tests` service uses a named Docker volume (typically `vendor_data`) for `/app/vendor` so the host `vendor/` directory is not required.
- Coverage is configured in `phpunit.xml` and focused on the `includes/` directory by default.
- If you prefer to run tests locally (without Docker), install Composer and dev dependencies and run `vendor/bin/pest --coverage`, but Docker is the best way in this repository to avoid local dependency friction.

### Optional: Accessibility testing (Pa11y)

This repository includes an optional accessibility scanning workflow using Pa11y (which uses Puppeteer/Chromium under the hood) to check pages for common WCAG issues. These scans are strictly optional — they are useful for local audits and CI jobs, but not required to run the PHP unit tests.

Notes:
- The Pa11y runner is installed into the `tests` image and depends on Node + Chromium libraries in that image. This increases the image size; only enable it where you need automated audits.
- Pa11y results may be redirected into the `logs/` directory as JSON files for review (example filenames: `logs/pa11y-login.json`).
- If a page takes a long time to render, set `PA11Y_TIMEOUT` (milliseconds) when running the command.

Quick commands (PowerShell):

1. Build the `tests` image (so Pa11y and Chromium are available):
```powershell
docker compose build --no-cache tests
```

2. Start the application services (web + DB):
```powershell
docker compose up -d web db
```

3. Run Pa11y for a single page (example: `login.php`) and save output to `logs/`:
```powershell
docker compose run --rm -e PA11Y_TIMEOUT=120000 tests sh -c "run-pa11y http://web/login.php > /app/logs/pa11y-login.json || true"
```

4. Run Pa11y for multiple pages (example sequence) and save each JSON:
```powershell
docker compose run --rm -e PA11Y_TIMEOUT=120000 tests sh -c "run-pa11y http://web/index.php > /app/logs/pa11y-index.json || true; run-pa11y http://web/login.php > /app/logs/pa11y-login.json || true; run-pa11y http://web/signup.php > /app/logs/pa11y-signup.json || true"
```

5. Review results (on the host):
```powershell
Get-Content .\logs\pa11y-login.json -Raw | ConvertFrom-Json
```

