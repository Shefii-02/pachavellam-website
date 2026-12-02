<?php

namespace App\Support;

/**
 * The admin "Leaderboard" dropdown is one choice that sets two columns: when the board opens (leaderboard_mode: after_end | always)
 * and who it ranks (leaderboard_scope: window = only students who attended inside the exam time | all = every first attempt).
 * Choices: after_end, always (window, as before), after_end_all, always_all.
 */
class LeaderboardChoice
{
    /** The two columns for a submitted choice. */
    public static function columns(?string $choice): array
    {
        $choice = (string) $choice;

        return [
            'leaderboard_mode' => str_starts_with($choice, 'always') ? 'always' : 'after_end',
            'leaderboard_scope' => str_ends_with($choice, '_all') ? 'all' : 'window',
        ];
    }

    /** The dropdown value for a stored mode + scope. */
    public static function choice(?string $mode, ?string $scope): string
    {
        return ($mode === 'always' ? 'always' : 'after_end') . ($scope === 'all' ? '_all' : '');
    }

    /** The four dropdown options as value => label. */
    public static function options(): array
    {
        return [
            'always' => 'Always open - only students who attended between the exam start and end, first attempt marks',
            'always_all' => 'Always open - every student who attended, any time, first attempt marks',
            'after_end' => 'Show after the exam ends - only students who attended between the exam start and end, first attempt marks',
            'after_end_all' => 'Show after the exam ends - every student who attended, any time, first attempt marks',
        ];
    }
}
