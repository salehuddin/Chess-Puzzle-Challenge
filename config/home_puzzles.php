<?php

return [

    /*
    | The puzzles a visitor can try in the home page hero, without an account.
    | From the public Lichess puzzle API (CC0). "fen" is the position before the
    | opponent's move, and moves[0] is that move (the format PuzzleEngine reads).
    | "goal" is "mate" or "best".
    */
    'puzzles' => [
        // Mate in 1, White to move.
        [
            'id' => 'mawko',
            'rating' => 714,
            'goal' => 'mate',
            'fen' => '6rk/1pp1qp2/3p4/p6p/4bQ2/1PP3PP/P2N1P1K/R7 b - - 1 28',
            'moves' => ['e4c6', 'f4h6'],
        ],
        // Mate in 2 with a rook sacrifice, White to move.
        [
            'id' => 'RPM3B',
            'rating' => 991,
            'goal' => 'mate',
            'fen' => '1r3r1k/p5p1/3R3p/3B3Q/1p6/P5P1/5qPK/4R3 b - - 1 28',
            'moves' => ['f2e1', 'd6h6', 'g7h6', 'h5h6'],
        ],
        // Knight fork, Black to move.
        [
            'id' => 'Sd8yh',
            'rating' => 960,
            'goal' => 'best',
            'fen' => '7k/1pB3p1/p2p3p/2n5/P1Pr4/1P3P2/R5PP/6K1 w - - 5 32',
            'moves' => ['a2b2', 'd4d1', 'g1f2', 'c5d3', 'f2e2', 'd3b2'],
        ],
    ],

    /*
    | A real photo of a medal for the hero, as a path under public/ (for example
    | "images/medal.webp"). Null shows no photo.
    */
    'medal_photo' => null,

];
