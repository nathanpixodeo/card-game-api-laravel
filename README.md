# 🃏 Card Game API

> **Laravel migration** của dự án [Card-Game-API](https://github.com/nathanpixodeo/Card-Game-API) gốc (Node.js/Express/MongoDB) — chuyển sang **Laravel 13 + MySQL + Sanctum**.

Dự án gốc được giữ backup tại thư mục [`card-game-backup/`](../card-game-backup/).

---

## 📦 Yêu cầu hệ thống

- PHP 8.3+
- Composer 2.x
- MySQL 8.0+
- Node.js & NPM (dành cho Vite, optional)

---

## 🚀 Cài đặt

```bash
# 1. Clone repository
git clone <your-new-repo-url> card-game-api
cd card-game-api

# 2. Cài PHP dependencies
composer install

# 3. Copy & cấu hình .env
cp .env.example .env
# Sửa các thông số trong .env:
#   DB_CONNECTION=mysql
#   DB_HOST=127.0.0.1
#   DB_PORT=3306
#   DB_DATABASE=card_game_api
#   DB_USERNAME=your_user
#   DB_PASSWORD=your_password

# 4. Tạo database
mysql -u root -e "CREATE DATABASE card_game_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 5. Chạy migrations
php artisan migrate

# 6. Tạo key cho ứng dụng (nếu chưa có)
php artisan key:generate

# 7. Khởi động server
php artisan serve
```

---

## 🔗 API Endpoints

### 🔐 Authentication (không cần token)

| Method | Endpoint | Mô tả |
|--------|----------|-------|
| `POST` | `/api/register` | Đăng ký tài khoản mới |
| `POST` | `/api/login` | Đăng nhập, nhận JWT |

#### `POST /api/register`

**Request body:**
```json
{
  "username": "john_doe",
  "email": "john@example.com",
  "phone": "0123456789",
  "password": "secret123",
  "password_confirm": "secret123"
}
```

**Response (201):**
```json
{
  "user": {
    "id": 1,
    "username": "john_doe",
    "email": "john@example.com",
    "phone": "0123456789",
    "role": "customer",
    "created_at": "2026-06-14T16:29:45.000000Z",
    "updated_at": "2026-06-14T16:29:45.000000Z"
  }
}
```

**Validation errors (400):**
```json
{
  "errors": "The email has already been taken."
}
```

#### `POST /api/login`

**Request body:**
```json
{
  "username": "john_doe",
  "password": "secret123"
}
```

**Response (200):**
```json
{
  "user": { "...user data..." },
  "jwt": "1|abc123...",
  "rjwt": "2|def456...",
  "result": "success"
}
```

**Sai thông tin (401):**
```json
{
  "error": "Username and Password are incorrect"
}
```

---

### 🔒 Authenticated (yêu cầu Bearer Token)

Header: `Authorization: Bearer {jwt}`

| Method | Endpoint | Mô tả |
|--------|----------|-------|
| `DELETE` | `/api/logout` | Thu hồi token hiện tại |
| `POST` | `/api/refresh-token` | Làm mới access token |
| `GET` | `/api/deck/new` | Tạo bộ bài mới |
| `GET` | `/api/deck/{id}` | Xem chi tiết bộ bài |
| `DELETE` | `/api/deck/{id}` | Xoá bộ bài |
| `GET` | `/api/deck/{id}/draw` | Rút bài từ bộ bài |

#### `DELETE /api/logout`

**Response (200):**
```json
{
  "result": "success"
}
```

#### `POST /api/refresh-token`

**Request body:**
```json
{
  "refreshToken": "2|def456..."
}
```

**Response (200):**
```json
{
  "accessToken": "3|xyz789..."
}
```

#### `GET /api/deck/new`

**Query parameters:**
| Param | Type | Default | Mô tả |
|-------|------|---------|-------|
| `deck_count` | int | 1 | Số bộ bài (max 20) |
| `shuffle` | bool | false | Xáo trộn bài |
| `jokers_enabled` | bool | false | Thêm 2 lá Joker |

**Response (200):**
```json
[
  {
    "success": true,
    "deck_id": 1,
    "remaining": 52,
    "shuffled": true
  }
]
```

#### `GET /api/deck/{id}`

**Response (200):**
```json
{
  "success": true,
  "deck_id": 1,
  "remaining": 52,
  "shuffled": false,
  "cards": [
    {
      "code": "AS",
      "image": "https://deckofcardsapi.com/static/img/AS.png",
      "images": {
        "svg": "https://deckofcardsapi.com/static/img/AS.svg",
        "png": "https://deckofcardsapi.com/static/img/AS.png"
      },
      "value": "ACE",
      "suit": "SPADES"
    }
  ]
}
```

#### `DELETE /api/deck/{id}`

**Response (200):**
```json
{
  "success": true
}
```

#### `GET /api/deck/{id}/draw`

**Query parameters:**
| Param | Type | Default | Mô tả |
|-------|------|---------|-------|
| `count` | int | 1 | Số lá bài rút |

**Response (200):**
```json
{
  "success": true,
  "deck_id": 1,
  "cards": [
    {
      "code": "AS",
      "image": "https://deckofcardsapi.com/static/img/AS.png",
      "images": { "svg": "...", "png": "..." },
      "value": "ACE",
      "suit": "SPADES"
    }
  ],
  "remaining": 51
}
```

**Hết bài (200):**
```json
{
  "success": false,
  "deck_id": 1,
  "message": "Deck is not enough cards to draw",
  "remaining": 0
}
```

---

## 🧪 Testing

```bash
# Chạy tất cả tests
php artisan test

# Chạy riêng từng test suite
php artisan test --filter=AuthTest
php artisan test --filter=DeckTest
```

Kết quả mong đợi: **12 tests passed, 32 assertions**.

---

## 🗄️ Cấu trúc database

### `users`

| Column | Type | Ghi chú |
|--------|------|---------|
| id | bigint (PK, auto-increment) | |
| username | varchar(255) | unique, required |
| email | varchar(255) | unique, required |
| phone | varchar(255) | nullable |
| role | varchar(255) | `customer` (mặc định) / `admin` |
| password | varchar(255) | bcrypt hash |
| remember_token | varchar(100) | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `personal_access_tokens`

Bảng mặc định của Sanctum để quản lý API tokens.

| Column | Type | Ghi chú |
|--------|------|---------|
| id | bigint (PK) | |
| tokenable_type | varchar(255) | `App\Models\User` |
| tokenable_id | bigint | FK → users.id |
| name | varchar(255) | `access-token` / `refresh-token` |
| token | varchar(64) | sha256 hash |
| abilities | text | nullable |
| expires_at | timestamp | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `decks`

| Column | Type | Ghi chú |
|--------|------|---------|
| id | bigint (PK, auto-increment) | |
| user_id | bigint | FK → users.id (cascade delete) |
| deck_count | int | Mặc định 1 |
| stack | json | Mảng mã lá bài (vd: `["AS","2H","KD"]`) |
| piles | json | Hiện tại luôn `{}` (dự trữ cho tính năng piles) |
| shuffled | tinyint(1) | 0/1 |
| last_used | timestamp | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

---

## 📂 Cấu trúc thư mục

```
├── app/
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php    # Xử lý register/login/logout/refresh
│   │   └── DeckController.php    # Xử lý deck CRUD + draw
│   ├── Models/
│   │   ├── User.php              # Model User (HasApiTokens)
│   │   └── Deck.php              # Model Deck (JSON casting)
│   └── Services/
│       └── DeckService.php       # Logic bộ bài: shuffle, card mapping
├── database/
│   └── migrations/
│       ├── ...create_users_table.php
│       ├── ...modify_users_table.php
│       ├── ...create_decks_table.php
│       └── ...create_personal_access_tokens_table.php
├── routes/
│   └── api.php                   # Định nghĩa tất cả API routes
├── public/
│   └── cards/                    # Static card images (52 + jokers)
│       ├── AS.png, AS.svg, ...
│       └── favicon/
├── tests/
│   ├── Feature/
│   │   ├── AuthTest.php          # 3 tests cho auth
│   │   └── DeckTest.php          # 7 tests cho deck operations
│   └── Unit/
└── phpunit.xml                   # Test config (MySQL testing DB)
```

---

## 🔄 So sánh: Express gốc vs Laravel mới

| Tính năng | Express (cũ) | Laravel (mới) |
|-----------|-------------|---------------|
| Framework | Express.js 4.17 | Laravel 13 |
| Language | JavaScript (Node.js) | PHP 8.3 |
| Database | MongoDB + Mongoose | MySQL + Eloquent |
| Auth | JWT (jsonwebtoken) + Session | Sanctum (token-based) |
| Validation | express-validator | Laravel Validator |
| Password | bcrypt | bcrypt (Hash facade) |
| Shuffle | `sort(() => 0.5 - Math.random())` | Fisher-Yates (`random_int`) |
| Testing | Không có | PHPUnit (12 tests) |

---

## 📜 Giấy phép

Dự án này được fork từ [Card-Game-API](https://github.com/nathanpixodeo/Card-Game-API) bởi **Nguyen Anh Nhat**.
