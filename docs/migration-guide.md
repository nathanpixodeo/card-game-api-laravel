# Hướng dẫn Migration: Express.js → Laravel

Tài liệu này ghi lại quá trình chuyển đổi từ dự án Card-Game-API gốc (Node.js/Express/MongoDB) sang Laravel 13 + MySQL.

---

## Kiến trúc

### Trước (Express.js)
```
Client → Express Router → Controller → Mongoose Model → MongoDB
```

### Sau (Laravel)
```
Client → Laravel Router → Controller → Eloquent Model → MySQL
```

---

## Database Mapping

### MongoDB → MySQL

| MongoDB Collection | MySQL Table | Ghi chú |
|-------------------|-------------|---------|
| `users` | `users` | Chuyển ObjectId → auto-increment ID |
| `decks` | `decks` | `stack` từ String JSON → JSON column |
| (sessions) | `personal_access_tokens` | Session → Sanctum token |

### Schema thay đổi

**users:**

| Express/MongoDB | Laravel/MySQL | Ghi chú |
|----------------|---------------|---------|
| `_id` (ObjectId) | `id` (bigint, auto-increment) | |
| `username` | `username` (varchar, unique) | Giữ nguyên |
| `email` | `email` (varchar, unique) | Giữ nguyên |
| `phone` | `phone` (varchar) | Giữ nguyên |
| `password` (bcrypt hash) | `password` (varchar) | Giữ nguyên |
| `role` (String: admin/customer) | `role` (varchar) | Giữ nguyên |
| `date_added` (Date) | `created_at` + `updated_at` | Laravel timestamps |
| (không có) | `remember_token` | Thêm cho Sanctum |

**decks:**

| Express/MongoDB | Laravel/MySQL | Ghi chú |
|----------------|---------------|---------|
| `_id` (ObjectId) | `id` (bigint) | |
| `user_id` (String) | `user_id` (bigint, FK) | Có foreign key constraint + cascade delete |
| `deck_count` (Number) | `deck_count` (int) | Giữ nguyên |
| `stack` (String JSON) | `stack` (json) | Dùng JSON column của MySQL |
| `piles` (String JSON) | `piles` (json) | Dùng JSON column |
| `shuffled` (Number 0/1) | `shuffled` (boolean) | Dùng boolean type |
| `last_used` (Date) | `last_used` (timestamp) | Giữ nguyên |
| (không có) | `created_at` + `updated_at` | Laravel timestamps |

---

## Authentication thay đổi

### Express (cũ)
- **JWT**: Dùng `jsonwebtoken` thư viện, HS256 algorithm
- **Session**: `express-session` + `connect-mongo`
- Token lưu trong `tokenList` (object in-memory)
- Lấy token từ: `body.token`, `query.token`, `headers["x-access-token"]`

### Laravel (mới)
- **Sanctum**: Dùng Laravel Sanctum, token-based auth
- Token lưu trong DB (`personal_access_tokens` table)
- Lấy token từ: `Authorization: Bearer {token}` header (Sanctum mặc định)
- Access token: 1 giờ | Refresh token: 10 năm

---

## Card Logic thay đổi

### Shuffle Algorithm

**Express (cũ) - Không an toàn:**
```javascript
let shuffle_deck = (deck) => {
    return deck.sort(() => 0.5 - Math.random());
}
```

**Laravel (mới) - Fisher-Yates:**
```php
public static function shuffle(array $cards): array
{
    $shuffled = $cards;
    for ($i = count($shuffled) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$shuffled[$i], $shuffled[$j]] = [$shuffled[$j], $shuffled[$i]];
    }
    return $shuffled;
}
```

### Card Mapping

Cả hai đều dùng mapping constants:
- `SUITS`: `S→SPADES, D→DIAMONDS, H→HEARTS, C→CLUBS, 1→BLACK, 2→RED`
- `VALUES`: `A→ACE, J→JACK, Q→QUEEN, K→KING, 0→10, X→JOKER`

### Image URLs

Giữ nguyên format: `https://deckofcardsapi.com/static/img/{CODE}.{png|svg}`

---

## Endpoints Mapping

| Express (cũ) | Laravel (mới) | Ghi chú |
|-------------|---------------|---------|
| `POST /api/register` | `POST /api/register` | Giống |
| `POST /api/authentication` | `POST /api/login` | Đổi tên |
| `DELETE /api/authentication` | `DELETE /api/logout` | Đổi tên |
| (không có route) | `POST /api/refresh-token` | Thêm route mới |
| `GET /api/deck/new` | `GET /api/deck/new` | Giống |
| `GET /api/deck/:id` | `GET /api/deck/{id}` | Laravel syntax |
| `DELETE /api/deck/:id` | `DELETE /api/deck/{id}` | Laravel syntax |
| `GET /api/deck/:id/draw` | `GET /api/deck/{id}/draw` | Laravel syntax |

---

## Middleware thay đổi

| Express | Laravel |
|---------|---------|
| `AuthMiddleWare.isAuth` | `auth:sanctum` |
| `loginRequired` (session) | `auth:sanctum` |
| `logoutRequired` (session check) | Không cần (Sanctum stateless) |
| `validateRegisterUser` | `Validator::make()` |
| `validateLoginUser` | `Validator::make()` |

---

## Error Handling

### Express (cũ)
```javascript
app.use((error, req, res, next) => {
    res.status(error.status || 500);
    res.json({ error: { message: error.message } });
});
```

### Laravel (mới)
Trong `bootstrap/app.php`:
```php
$exceptions->shouldRenderJsonWhen(
    fn (Request $request) => $request->is('api/*'),
);
```
Tất cả responses từ API routes đều trả về JSON format.
