<?php

$rawAlternates = (string) env('SEO_LOCALE_ALTERNATES', '');
$localeAlternates = array_values(array_filter(
    array_map('trim', explode(',', $rawAlternates)),
    static fn (string $locale): bool => $locale !== ''
));

return [
    'site_name' => env('SEO_SITE_NAME', env('APP_NAME', 'MediCore Hospital')),
    'default_description' => env(
        'SEO_DEFAULT_DESCRIPTION',
        'Book doctor serials online, view multi-shift availability, and manage outpatient, inpatient, and billing workflows at MediCore Hospital.'
    ),
    'default_image' => env('SEO_DEFAULT_IMAGE', 'images/medicore/og-preview.jpg'),
    'default_image_type' => env('SEO_DEFAULT_IMAGE_TYPE', 'image/jpeg'),
    'default_image_width' => (int) env('SEO_DEFAULT_IMAGE_WIDTH', 1200),
    'default_image_height' => (int) env('SEO_DEFAULT_IMAGE_HEIGHT', 630),
    'default_image_alt' => env(
        'SEO_DEFAULT_IMAGE_ALT',
        'MediCore Hospital — Trusted multi-specialty care and online serial booking'
    ),
    'locale' => env('SEO_LOCALE', 'en_US'),
    'locale_alternates' => $localeAlternates,
    'twitter_site' => env('SEO_TWITTER_SITE'),
    'twitter_creator' => env('SEO_TWITTER_CREATOR'),
    'default_article_author' => 'https://github.com/MLikhon2003',
];
