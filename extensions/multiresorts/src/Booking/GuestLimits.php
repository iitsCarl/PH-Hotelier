<?php

namespace DevCarl\Extensions\Multiresorts\Booking;

/**
 * How many adults and children one booking takes online: the setting of the
 * site (tab Booking), which each hotel may replace in its form. Empty, the
 * hotel follows the site.
 */
final class GuestLimits
{
    /**
     * The limit of a hotel.
     *
     * @param mixed $own Value of the column search_adults or search_children of the hotel.
     * @param int $site Setting of the site.
     * @param int $min 1 for the adults, 0 for the children.
     */
    public static function resolve($own, int $site, int $min): int
    {
        $own = is_scalar($own) ? trim((string) $own) : '';

        return SearchRequest::limit(preg_match('/^\d{1,3}$/', $own) ? (int) $own : $site, $min);
    }

    /**
     * What a search across hotels offers: the most that one of them takes, so that a
     * property rented to groups can be found. The site setting without any hotel.
     *
     * @param array<int,array{0:int,1:int}> $hotels The limits of each published hotel.
     * @param array{0:int,1:int} $site
     * @return array{0:int,1:int}
     */
    public static function widest(array $hotels, array $site): array
    {
        if ($hotels === []) {
            return [SearchRequest::limit($site[0], 1), SearchRequest::limit($site[1], 0)];
        }

        return [max(array_column($hotels, 0)), max(array_column($hotels, 1))];
    }
}
