<?php

namespace App\Support;

/**
 * Which trust pages exist, what each still needs, and whether the public may
 * see it. Values come from config/legal.php.
 */
class Legal
{
    /**
     * Each page lists every config/legal.php value it cannot be shown without.
     *
     * @var array<string, array{title: string, needs: array<int, string>}>
     */
    public const array PAGES = [
        'privacy' => [
            'title' => 'Privacy policy',
            'needs' => ['effective_date', 'minimum_age', 'minimum_age_ms', 'data_retention', 'data_retention_ms', 'hosting_location'],
        ],
        'terms' => [
            'title' => 'Terms',
            'needs' => ['effective_date', 'minimum_age', 'delivery_time'],
            // Choices written into the text that the owner has not confirmed.
            'confirm' => [
                'we may close an account that breaks the terms',
                "submitting a review lets us show it on the site with the player's first name",
                'the terms are governed by the law of Malaysia',
            ],
        ],
        'refund' => [
            'title' => 'Refund policy',
            'needs' => ['effective_date', 'refund_window', 'after_solving', 'damaged_lost', 'delivery_time'],
        ],
        'contact' => [
            'title' => 'Contact',
            'needs' => [],
        ],
    ];

    /** Needed by every page. */
    private const array IDENTITY = ['business_name', 'address', 'contact_email'];

    /** Shown when filled in, left out when empty. */
    public const array OPTIONAL = ['registration_number', 'phone'];

    /**
     * Labels for the marks in a draft.
     *
     * @var array<string, array{label: string}>
     */
    public const array FIELDS = [
        'effective_date' => ['label' => 'Effective date'],
        'business_name' => ['label' => 'Business name'],
        'registration_number' => ['label' => 'Business registration number'],
        'address' => ['label' => 'Business address'],
        'contact_email' => ['label' => 'Contact email'],
        'phone' => ['label' => 'Phone number'],
        'hosting_location' => ['label' => 'Country where the server is'],
        'refund_window' => ['label' => 'Refund window'],
        'after_solving' => ['label' => 'Refunds after solving starts'],
        'damaged_lost' => ['label' => 'Damaged or lost medals'],
        'delivery_time' => ['label' => 'Delivery time'],
        'minimum_age' => ['label' => 'Minimum age'],
        'minimum_age_ms' => ['label' => 'Minimum age (Malay)'],
        'data_retention' => ['label' => 'How long data is kept'],
        'data_retention_ms' => ['label' => 'How long data is kept (Malay)'],
    ];

    public static function value(string $key): ?string
    {
        $value = trim((string) config("legal.{$key}"));

        // A placeholder is as good as empty.
        if ($value === '' || stripos($value, '[TO ') !== false || in_array(strtoupper($value), ['TBD', 'TODO'], true)) {
            return null;
        }

        if ($key === 'contact_email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $value;
    }

    /**
     * What keeps this page from being shown to the public.
     *
     * @return array<int, string>
     */
    public static function missing(string $page): array
    {
        return array_values(array_filter(
            [...self::IDENTITY, ...self::PAGES[$page]['needs']],
            fn (string $key): bool => self::value($key) === null,
        ));
    }

    public static function isPublic(string $page): bool
    {
        return config('legal.published') === true && self::missing($page) === [];
    }

    /**
     * The pages that may be linked to.
     *
     * @param  array<int, string>|null  $only
     * @return array<string, string> slug => title
     */
    public static function publicPages(?array $only = null): array
    {
        $pages = [];

        foreach ($only ?? array_keys(self::PAGES) as $page) {
            if (self::isPublic($page)) {
                $pages[$page] = self::PAGES[$page]['title'];
            }
        }

        return $pages;
    }
}
