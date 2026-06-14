<?php

namespace App\Services;

class DeckService
{
    const CARDS = [
        'AS', '2S', '3S', '4S', '5S', '6S', '7S', '8S', '9S', '0S', 'JS', 'QS', 'KS',
        'AD', '2D', '3D', '4D', '5D', '6D', '7D', '8D', '9D', '0D', 'JD', 'QD', 'KD',
        'AC', '2C', '3C', '4C', '5C', '6C', '7C', '8C', '9C', '0C', 'JC', 'QC', 'KC',
        'AH', '2H', '3H', '4H', '5H', '6H', '7H', '8H', '9H', '0H', 'JH', 'QH', 'KH',
    ];

    const JOKERS = ['X1', 'X2'];

    const SUITS = [
        'S' => 'SPADES', 'D' => 'DIAMONDS',
        'H' => 'HEARTS', 'C' => 'CLUBS',
        '1' => 'BLACK', '2' => 'RED',
    ];

    const VALUES = [
        'A' => 'ACE', 'J' => 'JACK', 'Q' => 'QUEEN',
        'K' => 'KING', '0' => '10', 'X' => 'JOKER',
    ];

    const MAX_DECK = 20;

    public static function shuffle(array $cards): array
    {
        $shuffled = $cards;
        for ($i = count($shuffled) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$shuffled[$i], $shuffled[$j]] = [$shuffled[$j], $shuffled[$i]];
        }
        return $shuffled;
    }

    public static function cardToArray(string $code): array
    {
        return [
            'code' => $code,
            'image' => "https://deckofcardsapi.com/static/img/{$code}.png",
            'images' => [
                'svg' => "https://deckofcardsapi.com/static/img/{$code}.svg",
                'png' => "https://deckofcardsapi.com/static/img/{$code}.png",
            ],
            'value' => self::VALUES[$code[0]] ?? $code[0],
            'suit' => self::SUITS[$code[1]] ?? $code[1],
        ];
    }

    public static function buildDeck(bool $jokersEnabled = false): array
    {
        $cards = self::CARDS;
        if ($jokersEnabled) {
            $cards = array_merge($cards, self::JOKERS);
        }
        return $cards;
    }
}
