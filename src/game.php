<?php
function build_board(array $moves): array
{
    $board = array_fill(0, 9, null);
    foreach ($moves as $move) {
        $board[(int)$move['position']] = (int)$move['player_id'];
    }
    return $board;
}

function check_winner(array $board, int $playerXId, int $playerOId): ?int
{
    $winningLines = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6],
    ];

    foreach ($winningLines as $line) {
        [$a, $b, $c] = $line;
        if ($board[$a] !== null && $board[$a] === $board[$b] && $board[$a] === $board[$c]) {
            return $board[$a];
        }
    }

    return null;
}

function board_is_full(array $board): bool
{
    foreach ($board as $cell) {
        if ($cell === null) {
            return false;
        }
    }
    return true;
}
