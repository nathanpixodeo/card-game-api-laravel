# Hướng dẫn phát triển (Development Guide)

## Kiến trúc tổng quan

```
Layer          | Thành phần
---------------|-----------------------------------------------
Route          | routes/api.php
Controller     | App\Http\Controllers\Api\*
Service        | App\Services\DeckService.php
Model          | App\Models\User, Deck
Database       | MySQL (Eloquent ORM)
Auth           | Laravel Sanctum
```

## Thêm endpoint mới

### 1. Controller method

```php
// app/Http/Controllers/Api/DeckController.php
public function reshuffle(Request $request, $id): JsonResponse
{
    $deck = Deck::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
    $shuffled = DeckService::shuffle($deck->stack);
    $deck->update(['stack' => $shuffled, 'shuffled' => true]);

    return response()->json(['success' => true, 'remaining' => count($shuffled)]);
}
```

### 2. Route

```php
// routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    // ... existing routes
    Route::post('/deck/{id}/reshuffle', [DeckController::class, 'reshuffle']);
});
```

### 3. Test

```php
// tests/Feature/DeckTest.php
public function test_reshuffle_deck()
{
    $createResponse = $this->withToken($this->token)
        ->getJson('/api/deck/new');
    $deckId = $createResponse->json()[0]['deck_id'];

    $response = $this->withToken($this->token)
        ->postJson("/api/deck/{$deckId}/reshuffle");

    $response->assertStatus(200)->assertJson(['success' => true, 'remaining' => 52]);
}
```

## Quy ước code

- **Controllers**: Giữ logic tối thiểu, delegate business logic sang Services
- **Responses**: Luôn trả về `JsonResponse` với status code phù hợp
- **Validation**: Dùng `Validator::make()` ở đầu mỗi method
- **Authorization**: Dùng `$request->user()->id` để scope query
- **Error messages**: Dùng tiếng Anh (giữ tương thích với API gốc)

## Testing

### Chạy tests
```bash
php artisan test
php artisan test --filter=DeckTest
php artisan test --filter="test_create_new_deck"
```

### Coverage
```bash
php artisan test --coverage
```

### Test database
Tests dùng MySQL database riêng (`card_game_api_test`) với `RefreshDatabase` trait — tự động xoá và chạy migrations trước mỗi test.

## Deployment

### Yêu cầu
- PHP 8.3+
- MySQL 8.0+
- Composer 2.x
- Web server: Nginx / Apache

### Production checklist
```bash
# 1. Tắt debug
APP_DEBUG=false
APP_ENV=production

# 2. Cache config
php artisan config:cache
php artisan route:cache

# 3. Optimize
php artisan optimize

# 4. Set permissions
chmod -R 775 storage bootstrap/cache

# 5. Cấu hình webserver (Nginx example)
# server {
#     listen 80;
#     server_name your-domain.com;
#     root /path/to/public;
#     index index.php;
#     location / { try_files $uri $uri/ /index.php?$query_string; }
#     location ~ \.php$ { fastcgi_pass unix:/var/run/php/php8.3-fpm.sock; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; include fastcgi_params; }
# }
```

## Mở rộng

### Thêm suit mới
1. Thêm vào `DeckService::CARDS` constant
2. Thêm mapping trong `DeckService::SUITS`
3. Thêm image file vào `public/cards/`

### Thêm tính năng Piles
Bảng `decks` đã có cột `piles` (JSON). Để implement:
1. Thêm method trong `DeckController`
2. Parse/save `piles` từ request
3. Cập nhật `stack` khi move cards giữa piles

### Rate Limiting
```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->api(prepend: [
        \Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1',
    ]);
})
```
