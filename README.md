# Laravel Blog API

A RESTful blog API built with Laravel 13 & Sanctum. featuring token-based auth, OTP email verification, post management with publish/draft workflow, full-text search, and multi-language support (EN/FA).

---

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Running the Project](#running-the-project)
- [API Documentation](#blog-api-documentation)
- [Endpoints Summary](#endpoints-summary)
---

## Features

| Feature | Description |
|---|---|
| User Registration | Register with name, email, and password |
| Login / Logout | Token-based authentication via Sanctum |
| Email Verification | 6-digit OTP code sent to user email |
| Email Update | Change email (resets verification status) |
| Profile | Retrieve authenticated user information |
| Rate Limiting | Cooldown between OTP resend requests |
| Brute-force Protection | Max 5 attempts per OTP code |

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 |
| Auth | Laravel Sanctum 4 |
| PHP | >= 8.3 |
| Database | SQLite (default, swappable) |
| Mail | Log driver (dev) / SMTP (prod) |
| Cache | Database driver |

---

## Requirements

- PHP >= 8.3
- Composer
- SQLite / MySQL / PostgreSQL
- Node.js (optional, for assets)

---

## Installation

```bash
# 1. Clone the repository
git clone <repo-url> blog-api
cd blog-api

# 2. Install dependencies
composer install

# 3. Environment setup
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Run migrations
php artisan migrate

# 6. Start the development server
php artisan serve
```

The API will be available at `http://localhost:8000`.

---

## Configuration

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

> **Tip:** In development, emails are written to `storage/logs/laravel.log`.
> Set `MAIL_MAILER=smtp` and configure SMTP credentials for production.

---

## Running the Project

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
## Blog API Documentation

**Base URL:** `http://localhost:8000/api/v1`

---

### Global Headers

| Header | Value | Status |
|---|---|---|
| `Accept` | `application/json` | ⚙️ **Automatic** — set by server middleware, do NOT send manually |
| `Content-Type` | `application/json` | ✅ Required for `POST` / `PUT` requests with JSON body |
| `Content-Type` | `multipart/form-data` | ✅ Required only when uploading files |
| `Authorization` | `Bearer {token}` | 🔒 Required for protected endpoints |
| `Accept-Language` | `fa` or `en` | 🌐 Optional — controls response language |

> **Note:** The `Accept: application/json` header is **automatically injected** by the `ForceJsonResponse` middleware on every request. You do not need to send it, and sending it has no additional effect.

#### Language Priority

| Priority | Source | Example |
|---|---|---|
| 1️⃣ | `Accept-Language` header | `Accept-Language: fa` |
| 2️⃣ | `locale` query parameter | `?locale=fa` |
| 3️⃣ | `APP_LOCALE` in `.env` | Default fallback |

---

### Response Format

**Success:**
```json
{
  "data": { ... },
  "message": "Operation successful."
}
```

**Error:**
```json
{
  "message": "Error description.",
  "errors": { ... }
}
```

---

### HTTP Status Codes

| Code | Meaning |
|---|---|
| `200` | OK — Success |
| `201` | Created — Resource created |
| `401` | Unauthorized — Invalid credentials or missing/invalid token |
| `403` | Forbidden — Action not allowed |
| `404` | Not Found — Resource not found |
| `409` | Conflict — Resource already in desired state |
| `410` | Gone — Resource expired |
| `422` | Unprocessable Entity — Validation failed |
| `429` | Too Many Requests — Rate limit exceeded |

---

### 1. Register

Create a new user account and receive an API token.

```
POST /api/v1/register
```

**Auth:** ❌ Not required

**Headers:**

| Header | Required |
|---|---|
| `Content-Type: application/json` | ✅ Yes |

**Body Fields:**

| Field | Type | Required | Rules |
|---|---|---|---|
| `name` | string | ✅ Yes | max: 255 |
| `email` | string | ✅ Yes | valid email, unique, max: 255 |
| `password` | string | ✅ Yes | min: 8 characters |
| `password_confirmation` | string | ✅ Yes | must match `password` |

**Request Example:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

**Responses:**

| Code | Reason |
|---|---|
| `201` | User registered successfully. Returns user object + token. |
| `422` | Validation failed (missing fields, invalid email, password too short, confirmation mismatch, email already taken). |

**Success Response:**
```json
{
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "email_verified": false,
      "created_at": "2026-08-15T22:00:00.000000Z",
      "updated_at": "2026-08-15T22:00:00.000000Z"
    },
    "token": "1|abc123xyz...",
    "token_type": "Bearer"
  },
  "message": "Registered successfully."
}
```

> **Side effect:** A 6-digit OTP verification code is automatically sent to the user's email upon registration.

---

### 2. Login

Authenticate a user and receive an API token.

```
POST /api/v1/login
```

**Auth:** ❌ Not required

**Headers:**

| Header | Required |
|---|---|
| `Content-Type: application/json` | ✅ Yes |

**Body Fields:**

| Field | Type | Required | Rules |
|---|---|---|---|
| `email` | string | ✅ Yes | valid email format |
| `password` | string | ✅ Yes | — |

**Request Example:**
```json
{
  "email": "john@example.com",
  "password": "secret123"
}
```

**Responses:**

| Code | Reason |
|---|---|
| `200` | Login successful. Returns user object + token. |
| `401` | Invalid email or password. |
| `422` | Validation failed (missing email or password field). |

**Success Response:**
```json
{
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "email_verified": false,
      "created_at": "2026-08-15T22:00:00.000000Z",
      "updated_at": "2026-08-15T22:00:00.000000Z"
    },
    "token": "2|def456uvw...",
    "token_type": "Bearer"
  },
  "message": "Logged in successfully."
}
```

---

### 3. Logout 🔒

Revoke the current API token.

```
POST /api/v1/logout
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Body Fields:** None

**Responses:**

| Code | Reason |
|---|---|
| `200` | Token revoked successfully. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "message": "Logged out successfully."
}
```

---

### 4. Profile 🔒

Get the authenticated user's profile.

```
GET /api/v1/profile
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Body Fields:** None

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns user profile. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "email_verified": false,
    "created_at": "2026-08-15T22:00:00.000000Z",
    "updated_at": "2026-08-15T22:00:00.000000Z"
  }
}
```

---

### 5. Update Email 🔒

Change the user's email address. Resets verification status and invalidates pending OTP codes.

```
PUT /api/v1/profile/email
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |
| `Content-Type: application/json` | ✅ Yes |

**Body Fields:**

| Field | Type | Required | Rules |
|---|---|---|---|
| `email` | string | ✅ Yes | valid email, unique (excluding current user), max: 255 |

**Request Example:**
```json
{
  "email": "newemail@example.com"
}
```

**Responses:**

| Code | Reason |
|---|---|
| `200` | Email updated. Verification status reset to `false`. |
| `403` | Email is already verified and cannot be changed. |
| `422` | Validation failed (invalid format or email already taken by another user). |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "newemail@example.com",
    "email_verified": false,
    "created_at": "2026-08-15T22:00:00.000000Z",
    "updated_at": "2026-08-15T23:00:00.000000Z"
  },
  "message": "Email updated successfully."
}
```

---

### 6. Send Verification Code 🔒

Send a 6-digit OTP code to the user's email.

```
POST /api/v1/email-verification/send
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Body Fields:** None

**Responses:**

| Code | Reason |
|---|---|
| `200` | Code sent successfully. |
| `409` | Email is already verified. |
| `429` | Cooldown active (60 seconds between requests). |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "message": "Verification code has been sent to your email."
}
```

> **Note:** OTP expires after **60 minutes**. There is a **60-second cooldown** between send requests.

---

### 7. Verify Email 🔒

Verify the user's email using the 6-digit OTP code.

```
POST /api/v1/email-verification/verify
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |
| `Content-Type: application/json` | ✅ Yes |

**Body Fields:**

| Field | Type | Required | Rules |
|---|---|---|---|
| `code` | string | ✅ Yes | exactly 6 digits |

**Request Example:**
```json
{
  "code": "123456"
}
```

**Responses:**

| Code | Reason |
|---|---|
| `200` | Email verified successfully. |
| `409` | Email is already verified. |
| `404` | No verification code found. Must request a new one. |
| `410` | Code has expired. Must request a new one. |
| `422` | Invalid code. Returns remaining attempts count. |
| `429` | Too many attempts (max 5). Code invalidated, must request new one. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "message": "Your email has been verified successfully."
}
```

**Error Response (invalid code):**
```json
{
  "message": "Invalid verification code. 4 attempts remaining."
}
```

---

### 8. List Posts (Public)

Get a paginated list of published posts with optional search.

```
GET /api/v1/posts
```

**Auth:** ❌ Not required

**Headers:** None required

**Query Parameters:**

| Parameter | Type | Required | Rules | Default |
|---|---|---|---|---|
| `search` | string | ❌ No | max: 255 | — |
| `page` | integer | ❌ No | min: 1 | 1 |
| `per_page` | integer | ❌ No | min: 1, max: 50 | 15 |

**Request Example:**
```
GET /api/v1/posts?search=laravel&page=1&per_page=10
```

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns paginated list of published posts. |
| `422` | Validation failed (invalid page/per_page values). |

**Success Response:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "My Post",
      "slug": "my-post",
      "content": "...",
      "excerpt": "...",
      "image": null,
      "image_url": null,
      "status": "published",
      "is_published": true,
      "published_at": "2026-08-15T10:00:00.000000Z",
      "author": {
        "id": 1,
        "name": "John Doe"
      },
      "created_at": "2026-08-15T09:00:00.000000Z",
      "updated_at": "2026-08-15T10:00:00.000000Z"
    }
  ],
  "links": { ... },
  "meta": { ... }
}
```

---

### 9. Show Post (Public)

Get a single published post by its slug.

```
GET /api/v1/posts/{slug}
```

**Auth:** ❌ Not required

**Headers:** None required

**URL Parameters:**

| Parameter | Type | Required |
|---|---|---|
| `slug` | string | ✅ Yes |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns the post. |
| `404` | Post not found or post is a draft (drafts are not publicly visible). |

---

### 10. My Posts 🔒

Get all posts belonging to the authenticated user (both draft and published).

```
GET /api/v1/posts/me
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns paginated list of user's posts. |
| `401` | Missing or invalid token. |

---

### 11. My Published Posts 🔒

Get only published posts of the authenticated user.

```
GET /api/v1/posts/published
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns paginated list of user's published posts. |
| `401` | Missing or invalid token. |

---

### 12. My Draft Posts 🔒

Get only draft posts of the authenticated user.

```
GET /api/v1/posts/draft
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Returns paginated list of user's draft posts. |
| `401` | Missing or invalid token. |

---

### 13. Create Post 🔒

Create a new post.

```
POST /api/v1/posts
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |
| `Content-Type: application/json` | ✅ Yes (without image) |
| `Content-Type: multipart/form-data` | ✅ Yes (with image) |

**Body Fields:**

| Field | Type | Required | Rules |
|---|---|---|---|
| `title` | string | ✅ Yes | max: 255 |
| `content` | string | ✅ Yes | Markdown raw content |
| `excerpt` | string | ❌ No | max: 500 |
| `image` | file | ❌ No | jpg, jpeg, png, webp, gif — max: 4MB |
| `status` | string | ❌ No | `draft` or `published`. Default: `draft` |

**Request Example (JSON):**
```json
{
  "title": "My First Post",
  "content": "This is the content.",
  "excerpt": "Short summary",
  "status": "published"
}
```

**Responses:**

| Code | Reason |
|---|---|
| `201` | Post created successfully. |
| `422` | Validation failed (missing title/content, invalid status, invalid image). |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "data": {
    "id": 5,
    "title": "My First Post",
    "slug": "my-first-post",
    "content": "This is the content.",
    "excerpt": "Short summary",
    "image": null,
    "image_url": null,
    "status": "published",
    "is_published": true,
    "published_at": "2026-08-16T12:00:00.000000Z",
    "author": null,
    "created_at": "2026-08-16T12:00:00.000000Z",
    "updated_at": "2026-08-16T12:00:00.000000Z"
  },
  "message": "Post created successfully."
}
```

---

### 14. Update Post 🔒

Update an existing post. Only the post owner can update.

```
PUT /api/v1/posts/{post}
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |
| `Content-Type: application/json` | ✅ Yes (without image) |
| `Content-Type: multipart/form-data` | ✅ Yes (with image) |

**URL Parameters:**

| Parameter | Type | Required |
|---|---|---|
| `post` | integer (ID) | ✅ Yes |

**Body Fields (all optional — send only what you want to change):**

| Field | Type | Required | Rules |
|---|---|---|---|
| `title` | string | ❌ No | max: 255 (updates slug automatically) |
| `content` | string | ❌ No | — |
| `excerpt` | string | ❌ No | max: 500 (send `null` to clear) |
| `image` | file | ❌ No | jpg, jpeg, png, webp, gif — max: 4MB (replaces existing) |
| `remove_image` | boolean | ❌ No | `true` to delete current image |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Post updated successfully. |
| `403` | Not the post owner. |
| `404` | Post not found. |
| `422` | Validation failed. |
| `401` | Missing or invalid token. |

---

### 15. Delete Post 🔒

Delete a post. Only the post owner can delete.

```
DELETE /api/v1/posts/{post}
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**URL Parameters:**

| Parameter | Type | Required |
|---|---|---|
| `post` | integer (ID) | ✅ Yes |

**Responses:**

| Code | Reason |
|---|---|
| `200` | Post deleted successfully. |
| `403` | Not the post owner. |
| `404` | Post not found. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "message": "Post deleted successfully."
}
```

---

### 16. Publish Post 🔒

Change a draft post to published status.

```
POST /api/v1/posts/{post}/publish
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**URL Parameters:**

| Parameter | Type | Required |
|---|---|---|
| `post` | integer (ID) | ✅ Yes |

**Body Fields:** None

**Responses:**

| Code | Reason |
|---|---|
| `200` | Post published successfully. `published_at` is set. |
| `409` | Post is already published. |
| `403` | Not the post owner. |
| `404` | Post not found. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "data": { ... },
  "message": "Post published successfully."
}
```

---

### 17. Unpublish Post (Move to Draft) 🔒

Change a published post back to draft status.

```
POST /api/v1/posts/{post}/draft
```

**Auth:** ✅ Required

**Headers:**

| Header | Required |
|---|---|
| `Authorization: Bearer {token}` | ✅ Yes |

**URL Parameters:**

| Parameter | Type | Required |
|---|---|---|
| `post` | integer (ID) | ✅ Yes |

**Body Fields:** None

**Responses:**

| Code | Reason |
|---|---|
| `200` | Post moved to drafts. `published_at` is set to `null`. |
| `409` | Post is already a draft. |
| `403` | Not the post owner. |
| `404` | Post not found. |
| `401` | Missing or invalid token. |

**Success Response:**
```json
{
  "data": { ... },
  "message": "Post moved to drafts."
}
```

---

### Endpoints Summary

| # | Method | Endpoint | Auth | Description |
|---|---|---|---|---|
| 1 | `POST` | `/register` | ❌ | Register a new user |
| 2 | `POST` | `/login` | ❌ | Login and get token |
| 3 | `POST` | `/logout` | 🔒 | Revoke current token |
| 4 | `GET` | `/profile` | 🔒 | Get user profile |
| 5 | `PUT` | `/profile/email` | 🔒 | Update email address |
| 6 | `POST` | `/email-verification/send` | 🔒 | Send OTP code |
| 7 | `POST` | `/email-verification/verify` | 🔒 | Verify email with OTP |
| 8 | `GET` | `/posts` | ❌ | List published posts (public) |
| 9 | `GET` | `/posts/{slug}` | ❌ | Show single post (public) |
| 10 | `GET` | `/posts/me` | 🔒 | My posts (all) |
| 11 | `GET` | `/posts/published` | 🔒 | My published posts |
| 12 | `GET` | `/posts/draft` | 🔒 | My draft posts |
| 13 | `POST` | `/posts` | 🔒 | Create post |
| 14 | `PUT` | `/posts/{post}` | 🔒 | Update post |
| 15 | `DELETE` | `/posts/{post}` | 🔒 | Delete post |
| 16 | `POST` | `/posts/{post}/publish` | 🔒 | Publish a draft post |
| 17 | `POST` | `/posts/{post}/draft` | 🔒 | Unpublish (move to draft) |

---

### OTP Flow Diagram

```
Register ──► OTP auto-sent to email
                │
                ▼
     POST /email-verification/send ◄── (if code lost/expired)
                │
                │  60s cooldown
                ▼
     POST /email-verification/verify
                │
        ┌───────┼───────┐
        ▼       ▼       ▼
     ✅ 200  ❌ 422  ❌ 429
   Verified  Wrong   Too many
             code    attempts
             (5 max) (code deleted)
```

---

### Post Status Lifecycle

```
┌─────────┐         POST /{post}/publish         ┌───────────┐
│  DRAFT  │ ──────────────────────────────────►  │ PUBLISHED │
└─────────┘                                       └───────────┘
     ▲                                                  │
     │            POST /{post}/draft                    │
     └──────────────────────────────────────────────────┘
```

---

### Development Notes

| Item | Value |
|---|---|
| Mail driver (dev) | `log` — check `storage/logs/laravel.log` for OTP codes |
| Database | SQLite (default) |
| Seed test user | `php artisan db:seed` → `test@example.com` / `password` |
| OTP TTL | 60 minutes |
| OTP max attempts | 5 per code |
| Resend cooldown | 60 seconds |
| Image max size | 4 MB |
| Supported image formats | jpg, jpeg, png, webp, gif |