<?php

namespace DevCarl\Extensions\Multiresorts;

/**
 * What the search engines read of a hotel beyond what its page shows: the address of its page, its photos, its
 * position, its official rating, its facilities and its arrival and departure times, as microdata of the
 * schema.org/Hotel item of the page (meta and link elements inside the item; the name, address, description,
 * telephone and email are on the visible elements). Pure: the view gives the absolute addresses.
 */
final class HotelMicrodata
{
    /** Photos named, the first ones of the gallery. */
    private const MAX_IMAGES = 5;

    /**
     * @param array $data 'url' (absolute address of the page), 'images' (absolute addresses of the big photos),
     *                    'lat', 'lng', 'stars' (official rating, 0 for none), 'facilities' (names), 'check_in' and
     *                    'check_out' (times as entered, such as 15:00 or 15h00).
     * @return string Escaped HTML, to print inside the element that carries the item.
     */
    public static function html(array $data): string
    {
        $e = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $html = '';
        $url = (string) ($data['url'] ?? '');
        if (preg_match('~^https?://~i', $url)) {
            $html .= '<link itemprop="url" href="' . $e($url) . '">';
        }
        $images = array_values(array_filter((array) ($data['images'] ?? []), static function ($image): bool {
            return is_string($image) && preg_match('~^https?://~i', $image) === 1;
        }));
        foreach (array_slice(array_unique($images), 0, self::MAX_IMAGES) as $image) {
            $html .= '<link itemprop="image" href="' . $e($image) . '">';
        }
        $lat = $data['lat'] ?? null;
        $lng = $data['lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180 && ((float) $lat !== 0.0 || (float) $lng !== 0.0)) {
            $html .= '<div itemprop="geo" itemscope itemtype="https://schema.org/GeoCoordinates" hidden>'
                . '<meta itemprop="latitude" content="' . $e((float) $lat) . '"><meta itemprop="longitude" content="' . $e((float) $lng) . '"></div>';
        }
        $stars = (int) ($data['stars'] ?? 0);
        if ($stars >= 1 && $stars <= 5) {
            $html .= '<div itemprop="starRating" itemscope itemtype="https://schema.org/Rating" hidden>'
                . '<meta itemprop="ratingValue" content="' . $stars . '"></div>';
        }
        foreach ((array) ($data['facilities'] ?? []) as $facility) {
            $name = trim((string) $facility);
            if ($name !== '') {
                $html .= '<div itemprop="amenityFeature" itemscope itemtype="https://schema.org/LocationFeatureSpecification" hidden>'
                    . '<meta itemprop="name" content="' . $e($name) . '"><meta itemprop="value" content="true"></div>';
            }
        }
        foreach (['check_in' => 'checkinTime', 'check_out' => 'checkoutTime'] as $key => $property) {
            $time = self::time((string) ($data[$key] ?? ''));
            if ($time !== '') {
                $html .= '<meta itemprop="' . $property . '" content="' . $time . '">';
            }
        }

        return $html;
    }

    /**
     * A time of day as entered by a property (15:00, 15h, 15h30, 9:00) in the format of schema.org (15:00:00), or ''.
     */
    public static function time(string $value): string
    {
        if (!preg_match('/^\s*(\d{1,2})\s*(?:[:hH]\s*(\d{2})?)?\s*$/', $value, $m)) {
            return '';
        }
        $hours = (int) $m[1];
        $minutes = (int) ($m[2] ?? 0);
        if ($hours > 23 || $minutes > 59 || (!isset($m[2]) && strpbrk($value, ':hH') === false)) {
            return '';
        }

        return sprintf('%02d:%02d:00', $hours, $minutes);
    }
}
