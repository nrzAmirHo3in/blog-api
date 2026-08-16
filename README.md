# 🚀 Laravel Blog API

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Sanctum](https://img.shields.io/badge/Sanctum-4-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)

> A modern RESTful blog API built with **Laravel 13** & **Sanctum**  
> Featuring token-based auth, OTP email verification, publish/draft workflow, full-text search, and multi-language support (EN/FA).

---

## 📚 Documentation

> **📖 For complete API documentation, see [DOCUMENTATION.md](./DOCUMENTATION.md)**

---

## 📋 Table of Contents

- [✨ Features](#-features)
- [🛠 Tech Stack](#-tech-stack)
- [📦 Requirements](#-requirements)
- [⚙️ Installation](#️-installation)
- [🔧 Configuration](#-configuration)
- [🚀 Running the Project](#-running-the-project)

---

## ✨ Features

| Feature | Description |
|---------|-------------|
| 👤 **User Registration** | Register with name, email, and password |
| 🔐 **Login / Logout** | Token-based authentication via Sanctum |
| 📧 **Email Verification** | 6-digit OTP code sent to user email |
| ✉️ **Email Update** | Change email (resets verification status) |
| 👁 **Profile** | Retrieve authenticated user information |
| ⏱ **Rate Limiting** | Cooldown between OTP resend requests |
| 🛡 **Brute-force Protection** | Max 5 attempts per OTP code |

---

## 🛠 Tech Stack

| Layer | Technology |
|-------|------------|
| 🏗 Framework | Laravel 13 |
| 🔒 Auth | Laravel Sanctum 4 |
| 🐘 PHP | >= 8.3 |
| 💾 Database | SQLite (default, swappable) |
| 📨 Mail | Log driver (dev) / SMTP (prod) |
| ⚡ Cache | Database driver |

---

## 📦 Requirements

- ✅ PHP >= 8.3
- ✅ Composer
- ✅ SQLite / MySQL / PostgreSQL
- ✅ Node.js *(optional, for assets)*

---

## ⚙️ Installation

```bash
# 1️⃣ Clone the repository
git clone <repo-url> blog-api
cd blog-api

# 2️⃣ Install dependencies
composer install

# 3️⃣ Environment setup
cp .env.example .env

# 4️⃣ Generate application key
php artisan key:generate

# 5️⃣ Run migrations
php artisan migrate

# 6️⃣ Start the development server
php artisan serve
```

> 🌐 The API will be available at `http://localhost:8000`

---

## 🔧 Configuration

### `.env` — Key Variables

```env
APP_NAME="Blog API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

# Database (SQLite by default)
DB_CONNECTION=sqlite

# Mail — uses "log" driver in development
MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> 💡 **Tip:** In development, emails are written to `storage/logs/laravel.log`.  
> Set `MAIL_MAILER=smtp` and configure SMTP credentials for production.

---

## 🚀 Running the Project

```bash
# Development server
php artisan serve

# Run tests
php artisan test

# Run code formatter
./vendor/bin/pint

# Clear all caches
php artisan optimize:clear

# Seed a test user
php artisan db:seed
```

---

## 📄 License

This project is licensed under the [MIT License](./LICENSE).
