<?php

namespace DevCarl\Extensions\Multiresorts\Booking;

use DevCarl\Extensions\Multiresorts\Pricing\Stay;

/**
 * Stay searched by a visitor, read from the query string (arrival,
 * departure, adults, children, ages[]). Errors are front text keys.
 */
final class SearchRequest
{
    /** The most adults and children one booking takes online, unless the site or the property sets its own. */
    public const MAX_ADULTS = 12;
    public const MAX_CHILDREN = 8;
    /** The highest limit a site or a property may set: a group of this size rents a property as a whole. */
    public const LIMIT_CEILING = 99;

    /** @var string */
    public $arrival = '';
    /** @var string */
    public $departure = '';
    /** @var int */
    public $adults = 2;
    /** @var int Children announced, even when their ages are missing. */
    public $children = 0;
    /** @var int[] */
    public $childrenAges = [];
    /** @var string[] Front text keys. */
    public $errors = [];
    /** @var int The most adults the search offers, for the property or the site searched. */
    public $maxAdults = self::MAX_ADULTS;
    /** @var int The most children the search offers. */
    public $maxChildren = self::MAX_CHILDREN;
    /** @var bool */
    private $submitted = false;

    /**
     * @param int $maxAdults The most adults one booking takes online (setting of the site or of the property).
     * @param int $maxChildren The most children; more guests than the limits make the search invalid.
     */
    public static function fromQuery(array $query, string $today, int $maxAdults = self::MAX_ADULTS, int $maxChildren = self::MAX_CHILDREN): self
    {
        $request = new self();
        $request->maxAdults = self::limit($maxAdults, 1);
        $request->maxChildren = self::limit($maxChildren, 0);
        $request->arrival = self::scalar($query['arrival'] ?? '');
        $request->departure = self::scalar($query['departure'] ?? '');
        // Without any date, the visitor browses (a filter chosen, a form sent empty): nothing is wrong.
        $request->submitted = $request->arrival !== '' || $request->departure !== ''
            || (array_key_exists('arrival', $query) && !is_scalar($query['arrival']))
            || (array_key_exists('departure', $query) && !is_scalar($query['departure']));
        $request->adults = self::bounded($query['adults'] ?? null, 1, self::LIMIT_CEILING, 2);
        $request->children = self::bounded($query['children'] ?? null, 0, self::LIMIT_CEILING, 0);
        if (!$request->submitted) {
            // Browsing: the form simply offers no more than the limits.
            $request->adults = min($request->adults, $request->maxAdults);
            $request->children = min($request->children, $request->maxChildren);
        }

        $ages = is_array($query['ages'] ?? null) ? array_values($query['ages']) : [];
        foreach (array_slice($ages, 0, $request->children) as $age) {
            $age = self::scalar($age);
            if (preg_match('/^\d{1,2}$/', $age) && (int) $age <= Stay::MAX_CHILD_AGE) {
                $request->childrenAges[] = (int) $age;
            }
        }

        if (!$request->submitted) {
            return $request;
        }
        if (!Stay::isDate($request->arrival) || !Stay::isDate($request->departure)) {
            $request->errors[] = 'MR_ERROR_SEARCH_DATES';
        } elseif ($request->arrival < $today) {
            $request->errors[] = 'MR_ERROR_SEARCH_PAST';
        } elseif ($request->departure <= $request->arrival) {
            $request->errors[] = 'MR_ERROR_SEARCH_DEPARTURE';
        } elseif (Stay::daysBetween($request->arrival, $request->departure) > Stay::MAX_NIGHTS) {
            $request->errors[] = 'MR_ERROR_SEARCH_LENGTH';
        }
        if ($request->adults > $request->maxAdults || $request->children > $request->maxChildren) {
            // A larger group than the property books online: said, never cut down to the limits without a word.
            $request->errors[] = 'MR_ERROR_SEARCH_GUESTS';
        } elseif (count($request->childrenAges) < $request->children) {
            $request->errors[] = 'MR_ERROR_SEARCH_AGES';
        }

        return $request;
    }

    /**
     * A limit of the site or of a property, kept between $min and the ceiling.
     */
    public static function limit(int $value, int $min): int
    {
        return max($min, min(self::LIMIT_CEILING, $value));
    }

    /**
     * Search of the stay held by the booking cart, for its links.
     *
     * @param int[] $childrenAges
     */
    public static function forStay(string $arrival, string $departure, int $adults, array $childrenAges): self
    {
        $request = new self();
        $request->submitted = true;
        $request->arrival = $arrival;
        $request->departure = $departure;
        $request->adults = $adults;
        $request->childrenAges = array_values($childrenAges);
        $request->children = count($request->childrenAges);

        return $request;
    }

    public function isSubmitted(): bool
    {
        return $this->submitted;
    }

    public function isValid(): bool
    {
        return $this->submitted && $this->errors === [];
    }

    public function nights(): int
    {
        return $this->isValid() ? Stay::daysBetween($this->arrival, $this->departure) : 0;
    }

    public function guests(): int
    {
        return $this->adults + count($this->childrenAges);
    }

    /**
     * @throws \InvalidArgumentException When the search is not valid.
     */
    public function stay(string $today): Stay
    {
        return Stay::create($this->arrival, $this->departure, $this->adults, $this->childrenAges, $today);
    }

    /**
     * Parameters of the search, for a link or a hidden form.
     *
     * @return array{arrival:string,departure:string,adults:int,children:int,ages:int[]}
     */
    public function query(): array
    {
        return [
            'arrival' => $this->arrival,
            'departure' => $this->departure,
            'adults' => $this->adults,
            'children' => count($this->childrenAges),
            'ages' => $this->childrenAges
        ];
    }

    public function queryString(): string
    {
        return http_build_query($this->query(), '', '&', PHP_QUERY_RFC3986);
    }

    private static function scalar($value): string
    {
        return is_scalar($value) ? mb_substr(trim((string) $value), 0, 20) : '';
    }

    private static function bounded($value, int $min, int $max, int $default): int
    {
        $value = self::scalar($value ?? '');
        if (!preg_match('/^\d{1,3}$/', $value)) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }
}
