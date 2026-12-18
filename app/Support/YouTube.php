<?php

namespace App\Support;

final class YouTube
{
    /** Video ID from a watch, youtu.be, shorts, embed or live link, or a bare ID; null when none is found. */
    public static function id(?string $value): ?string
    {
        $value = trim((string) $value);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }

        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pattern, $value, $match) ? $match[1] : null;
    }

    /** Shorts are vertical, so the card and its thumbnail switch to 9:16. */
    public static function isShort(?string $value): bool
    {
        return self::id($value) !== null && str_contains((string) $value, '/shorts/');
    }
}
