<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeckTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_create_new_deck()
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/deck/new');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json());
        $this->assertEquals(52, $response->json()[0]['remaining']);
    }

    public function test_create_shuffled_deck()
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/deck/new?shuffle=true');

        $response->assertStatus(200);
        $this->assertTrue($response->json()[0]['shuffled']);
    }

    public function test_create_deck_with_jokers()
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/deck/new?jokers_enabled=true');

        $response->assertStatus(200);
        $this->assertEquals(54, $response->json()[0]['remaining']);
    }

    public function test_get_deck()
    {
        $createResponse = $this->withToken($this->token)
            ->getJson('/api/deck/new');
        $deckId = $createResponse->json()[0]['deck_id'];

        $response = $this->withToken($this->token)
            ->getJson("/api/deck/{$deckId}");

        $response->assertStatus(200)
            ->assertJsonStructure(['deck_id', 'remaining', 'cards']);
    }

    public function test_draw_cards()
    {
        $createResponse = $this->withToken($this->token)
            ->getJson('/api/deck/new');
        $deckId = $createResponse->json()[0]['deck_id'];

        $response = $this->withToken($this->token)
            ->getJson("/api/deck/{$deckId}/draw?count=5");

        $response->assertStatus(200);
        $this->assertCount(5, $response->json()['cards']);
        $this->assertEquals(47, $response->json()['remaining']);
    }

    public function test_delete_deck()
    {
        $createResponse = $this->withToken($this->token)
            ->getJson('/api/deck/new');
        $deckId = $createResponse->json()[0]['deck_id'];

        $response = $this->withToken($this->token)
            ->deleteJson("/api/deck/{$deckId}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_cannot_access_without_token()
    {
        $response = $this->getJson('/api/deck/new');
        $response->assertStatus(401);
    }
}
