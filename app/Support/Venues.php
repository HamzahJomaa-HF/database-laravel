<?php

namespace App\Support;

/** Venue => parent venue lookup, from config/venues.php. */
class Venues
{
    /** @return string[] */
    public static function parents(): array
    {
        return array_keys(config('venues.groups', []));
    }

    /** Parent of a known venue (any listed spelling), or null when the venue isn't in the list. */
    public static function parentOf(?string $venue): ?string
    {
        $key = self::normalize($venue);
        if ($key === '') {
            return null;
        }

        foreach (config('venues.aliases', []) as $alias => $name) {
            if (self::normalize($alias) === $key) {
                $key = self::normalize($name);
                break;
            }
        }

        foreach (config('venues.groups', []) as $parent => $venues) {
            foreach ($venues as $name) {
                if (self::normalize($name) === $key) {
                    return $parent;
                }
            }
        }

        return null;
    }

    /** Whether the venue can be picked directly in the activity form. */
    public static function isListed(?string $venue): bool
    {
        return in_array($venue, array_merge(...array_values(config('venues.groups', [[]]))), true);
    }

    private static function normalize(?string $venue): string
    {
        $venue = preg_replace('/\s*[\-–—]\s*/u', '-', trim((string) $venue));

        return mb_strtolower(preg_replace('/\s+/u', ' ', $venue));
    }
}
