# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

Project overview
- This repository is primarily a static website (HTML/CSS/JS) with a small amount of PHP used for dynamic content.
- Frontend uses Bootstrap, jQuery, WOW.js animations, and Owl Carousel. Custom JS lives in js/main.js.
- There is a PHP page (select.php) that queries a local MySQL database to list masjids. Composer dependencies (phpmailer/phpmailer, vlucas/phpdotenv) are present but not widely used in the current pages.
- There is a Node package.json that declares axios, but no build tooling or scripts; the site is served as static files (plus PHP endpoints when needed).

Common commands
Windows PowerShell is assumed (pwsh). Run these from the repo root.

- Install PHP dependencies (Composer)
  - composer install

- Install Node dependencies (locked to package-lock.json)
  - npm ci

- Start a local PHP development server (serves both static HTML and PHP)
  - php -S 127.0.0.1:8000 -t .
  - Then open http://127.0.0.1:8000/index.html

- Linting
  - Not configured in this repo (no ESLint/Prettier or PHP linters found).

- Tests
  - Not configured in this repo (no JS or PHP test frameworks found). Running a single test is not applicable.

Backend notes (select.php)
- select.php connects to MySQL using mysqli with hardcoded connection parameters and expects a database named masjid_portal and a table masjids with columns: id, masjid_name, street_address, city, state, logo_path.
- If you plan to work on select.php locally, ensure a MySQL instance is running and that these structures exist. The current code reads values and renders cards linking to timing_screen.php?id=... (implementations for timing screens are outside the current snippet).
- The repository includes vlucas/phpdotenv; migrating hardcoded DB config in select.php to a .env file is supported by existing dependencies if you decide to refactor.

Frontend layout and behavior
- Entry points: index.html, about.html, contact.html, blog.html, team.html, testimonial.html, Registration_otp.html, login.html, iqamah.html, and others under the repo root.
- Styles: css/ contains site styles (bootstrap.min.css, style.css plus variant snackbar styles). Additional vendor CSS is in lib/.
- Scripts: js/main.js initializes spinner behavior, sticky navbar styling on scroll, back-to-top button, and the Owl Carousel for testimonials. Vendor scripts reside in lib/.
- Vendor assets: lib/ contains animate, waypoints, wow, and owlcarousel libraries. Note that lib/waypoints/links.php only exposes a simple mapping to a minified JS path.

Node/composer context
- Node: package.json exists with axios in dependencies but there are no npm scripts and no bundler configuration. No in-repo references to axios were found in js/ or HTML files.
- PHP/Composer: composer.json requires phpmailer/phpmailer and vlucas/phpdotenv. PHPMailer is suitable for contact or notification features; dotenv supports environment configuration if introduced.

Repository metadata
- README.md currently has only the project title, no additional instructions.
- No CLAUDE.md, Cursor rules, or Copilot instruction files were found.
