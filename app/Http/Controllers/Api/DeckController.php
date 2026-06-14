<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Services\DeckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeckController extends Controller
{
    public function newDeck(Request $request): JsonResponse
    {
        $dcount = min((int) $request->query('deck_count', 1), DeckService::MAX_DECK);
        $jokersEnabled = $request->query('jokers_enabled') === 'true';
        $dshuffle = $request->query('shuffle') === 'true';

        if ($dcount > DeckService::MAX_DECK) {
            return response()->json(['errors' => ['msg' => 'The max number of Decks is ' . DeckService::MAX_DECK . '.']]);
        }

        $tmpresults = [];

        for ($i = 0; $i < $dcount; $i++) {
            $cards = DeckService::buildDeck($jokersEnabled);

            if ($dshuffle) {
                $cards = DeckService::shuffle($cards);
            }

            $deck = Deck::create([
                'user_id' => $request->user()->id,
                'deck_count' => 1,
                'stack' => $cards,
                'piles' => [],
                'shuffled' => $dshuffle,
            ]);

            $tmpresults[] = [
                'success' => true,
                'deck_id' => $deck->id,
                'remaining' => count($cards),
                'shuffled' => $dshuffle,
            ];
        }

        return response()->json($tmpresults);
    }

    public function getDeck(Request $request, $id): JsonResponse
    {
        $deck = Deck::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$deck) {
            return response()->json(['errors' => ['msg' => 'Deck not found.']], 404);
        }

        $cards = array_map(fn($code) => DeckService::cardToArray($code), $deck->stack);

        return response()->json([
            'success' => true,
            'deck_id' => $deck->id,
            'remaining' => count($deck->stack),
            'shuffled' => $deck->shuffled,
            'cards' => $cards,
        ]);
    }

    public function removeDeck(Request $request, $id): JsonResponse
    {
        $deck = Deck::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$deck) {
            return response()->json(['errors' => ['msg' => 'Deck not found.']], 404);
        }

        $deck->delete();

        return response()->json(['success' => true]);
    }

    public function draw(Request $request, $id): JsonResponse
    {
        $cdraw = max(1, (int) $request->query('count', 1));

        $deck = Deck::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$deck) {
            return response()->json(['errors' => ['msg' => 'Deck not found.']], 404);
        }

        $stack = $deck->stack;

        if (count($stack) < $cdraw) {
            return response()->json([
                'success' => false,
                'deck_id' => $deck->id,
                'message' => 'Deck is not enough cards to draw',
                'remaining' => count($stack),
            ]);
        }

        $drawCards = array_slice($stack, 0, $cdraw);
        $remaining = array_slice($stack, $cdraw);

        $deck->update(['stack' => $remaining]);

        $cards = array_map(fn($code) => DeckService::cardToArray($code), $drawCards);

        return response()->json([
            'success' => true,
            'deck_id' => $deck->id,
            'cards' => $cards,
            'remaining' => count($remaining),
        ]);
    }
}
