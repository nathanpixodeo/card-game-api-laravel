# 📖 Card Game API — Tài liệu chi tiết

## Tổng quan

Đây là API server cho các ứng dụng game bài, hỗ trợ:

- Quản lý người dùng (đăng ký, đăng nhập, xác thực token)
- Quản lý bộ bài chuẩn 52 lá (có tuỳ chọn Joker)
- Rút bài, xáo bài, truy vấn bộ bài
- Hỗ trợ đa bộ bài (tối đa 20 bộ cùng lúc)

Base URL: `http://localhost:8000/api`

---

## 1. Xác thực (Authentication)

### 1.1 Đăng ký

Tạo tài khoản người dùng mới.

```
POST /api/register
Content-Type: application/json
```

**Body:**

```json
{
  "username": "string (required, min:2, unique)",
  "email": "string (required, valid email, unique)",
  "phone": "string (required)",
  "password": "string (required, min:6)",
  "password_confirm": "string (required, must match password)"
}
```

**Success (201):**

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

**Error (400 - Validation):**

```json
{
  "errors": "The email has already been taken."
}
```

### 1.2 Đăng nhập

Xác thực người dùng và nhận JWT token.

```
POST /api/login
Content-Type: application/json
```

**Body:**

```json
{
  "username": "string (required)",
  "password": "string (required, min:6)"
}
```

**Success (200):**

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
  },
  "jwt": "1|abc123def456...",
  "rjwt": "2|ghi789jkl012...",
  "result": "success"
}
```

**Error (401 - Sai thông tin):**

```json
{
  "error": "Username and Password are incorrect"
}
```

> **Lưu ý:** `jwt` là access token (hết hạn sau 1 giờ), `rjwt` là refresh token (hết hạn sau 10 năm). Cả hai đều là [Sanctum plain-text tokens](https://laravel.com/docs/sanctum).

### 1.3 Đăng xuất

Thu hồi token hiện tại. Yêu cầu `Authorization: Bearer {token}`.

```
DELETE /api/logout
Authorization: Bearer 1|abc123def456...
```

**Success (200):**

```json
{
  "result": "success"
}
```

### 1.4 Làm mới Access Token

```
POST /api/refresh-token
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**

```json
{
  "refreshToken": "2|ghi789jkl012..."
}
```

**Success (200):**

```json
{
  "accessToken": "3|mno345pqr678..."
}
```

**Error (403):**

```json
{
  "message": "Invalid refresh token."
}
```

---

## 2. Bộ bài (Deck)

Tất cả endpoints trong section này đều yêu cầu `Authorization: Bearer {jwt}` header.

### 2.1 Tạo bộ bài mới

```
GET /api/deck/new?shuffle=true&deck_count=1&jokers_enabled=false
Authorization: Bearer {token}
```

**Query parameters:**

| Parameter | Type | Default | Mô tả |
|-----------|------|---------|-------|
| `deck_count` | int | 1 | Số lượng bộ bài (1-20) |
| `shuffle` | bool | false | Xáo trộn bài sau khi tạo |
| `jokers_enabled` | bool | false | Thêm 2 lá Joker (X1, X2) |

**Success (200):**

Mỗi bộ bài tạo ra sẽ có một object trong mảng kết quả:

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

Với nhiều bộ bài:

```json
[
  { "success": true, "deck_id": 1, "remaining": 52, "shuffled": false },
  { "success": true, "deck_id": 2, "remaining": 52, "shuffled": false }
]
```

**Error - Quá số lượng (200):**

```json
{
  "errors": {
    "msg": "The max number of Decks is 20."
  }
}
```

### 2.2 Xem bộ bài

Lấy thông tin chi tiết của bộ bài, bao gồm danh sách tất cả lá bài.

```
GET /api/deck/{id}
Authorization: Bearer {token}
```

**Success (200):**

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
    },
    {
      "code": "2H",
      "image": "https://deckofcardsapi.com/static/img/2H.png",
      "images": {
        "svg": "https://deckofcardsapi.com/static/img/2H.svg",
        "png": "https://deckofcardsapi.com/static/img/2H.png"
      },
      "value": "2",
      "suit": "HEARTS"
    }
  ]
}
```

**Error (404):**

```json
{
  "errors": {
    "msg": "Deck not found."
  }
}
```

> **Lưu ý:** Người dùng chỉ có thể xem bộ bài của chính mình.

### 2.3 Xoá bộ bài

```
DELETE /api/deck/{id}
Authorization: Bearer {token}
```

**Success (200):**

```json
{
  "success": true
}
```

### 2.4 Rút bài

Rút một hoặc nhiều lá bài từ trên cùng của bộ bài.

```
GET /api/deck/{id}/draw?count=2
Authorization: Bearer {token}
```

**Query parameters:**

| Parameter | Type | Default | Mô tả |
|-----------|------|---------|-------|
| `count` | int | 1 | Số lá bài rút (tối thiểu 1) |

**Success (200):**

```json
{
  "success": true,
  "deck_id": 1,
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
    },
    {
      "code": "KH",
      "image": "https://deckofcardsapi.com/static/img/KH.png",
      "images": {
        "svg": "https://deckofcardsapi.com/static/img/KH.svg",
        "png": "https://deckofcardsapi.com/static/img/KH.png"
      },
      "value": "KING",
      "suit": "HEARTS"
    }
  ],
  "remaining": 50
}
```

**Error - Hết bài (200):**

```json
{
  "success": false,
  "deck_id": 1,
  "message": "Deck is not enough cards to draw",
  "remaining": 0
}
```

> **Cơ chế:** Các lá bài được rút từ đầu mảng (index 0) và bị xoá khỏi `stack`. Mỗi lần rút sẽ cập nhật database ngay lập tức.

---

## 3. Mã lá bài (Card Codes)

### 3.1 Standard 52 lá

Mỗi lá bài được biểu diễn bằng mã 2 ký tự: `{VALUE}{SUIT}`.

| Suit | Ký tự | Ví dụ |
|------|-------|-------|
| Spades ♠ | `S` | `AS` (Ace of Spades) |
| Diamonds ♦ | `D` | `KD` (King of Diamonds) |
| Clubs ♣ | `C` | `7C` (7 of Clubs) |
| Hearts ♥ | `H` | `3H` (3 of Hearts) |

**Giá trị:**

| Ký tự | Ý nghĩa |
|-------|---------|
| `A` | Ace |
| `2`-`9` | 2-9 |
| `0` | 10 |
| `J` | Jack |
| `Q` | Queen |
| `K` | King |

### 3.2 Joker (tuỳ chọn)

| Mã | Mô tả |
|----|-------|
| `X1` | Joker Black |
| `X2` | Joker Red |

### 3.3 Danh sách đầy đủ

```
AS, 2S, 3S, 4S, 5S, 6S, 7S, 8S, 9S, 0S, JS, QS, KS  (13 lá Spades)
AD, 2D, 3D, 4D, 5D, 6D, 7D, 8D, 9D, 0D, JD, QD, KD  (13 lá Diamonds)
AC, 2C, 3C, 4C, 5C, 6C, 7C, 8C, 9C, 0C, JC, QC, KC  (13 lá Clubs)
AH, 2H, 3H, 4H, 5H, 6H, 7H, 8H, 9H, 0H, JH, QH, KH  (13 lá Hearts)
X1, X2                                                  (Joker)
```

---

## 4. Static Images

Card images được serve từ: `http://localhost:8000/cards/{CODE}.png`

Ví dụ:
- `http://localhost:8000/cards/AS.png` — Ace of Spades
- `http://localhost:8000/cards/KD.png` — King of Diamonds
- `http://localhost:8000/cards/X1.png` — Joker

Cả `.png` và `.svg` đều có sẵn.

---

## 5. Mã lỗi HTTP

| Status | Ý nghĩa |
|--------|---------|
| 200 | Thành công |
| 201 | Tạo thành công (register) |
| 400 | Validation error (thiếu/dữ liệu không hợp lệ) |
| 401 | Unauthorized (sai token/thông tin đăng nhập) |
| 403 | Forbidden (token hết hạn/không hợp lệ) |
| 404 | Not found (deck không tồn tại) |
| 500 | Internal Server Error |

---

## 6. CURL Examples

```bash
# Đăng ký
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"username":"test","email":"test@test.com","phone":"123","password":"pass123","password_confirm":"pass123"}'

# Đăng nhập (lấy token)
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"username":"test","password":"pass123"}'

# Tạo bộ bài (có xáo)
curl http://localhost:8000/api/deck/new?shuffle=true \
  -H "Authorization: Bearer 1|abc123..."

# Xem bộ bài
curl http://localhost:8000/api/deck/1 \
  -H "Authorization: Bearer 1|abc123..."

# Rút 3 lá
curl "http://localhost:8000/api/deck/1/draw?count=3" \
  -H "Authorization: Bearer 1|abc123..."

# Xoá bộ bài
curl -X DELETE http://localhost:8000/api/deck/1 \
  -H "Authorization: Bearer 1|abc123..."

# Đăng xuất
curl -X DELETE http://localhost:8000/api/logout \
  -H "Authorization: Bearer 1|abc123..."
```
