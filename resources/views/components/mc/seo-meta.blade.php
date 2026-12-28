@props([
    'seo' => [],
    'title' => null,
    'description' => null,
    'canonical' => null,
    'type' => null,
    'image' => null,
    'imageType' => null,
    'imageWidth' => null,
    'imageHeight' => null,
    'imageAlt' => null,
    'locale' => null,
    'localeAlternates' => null,
    'audio' => null,
    'video' => null,
    'twitterCard' => null,
    'twitterSite' => null,
    'twitterCreator' => null,
    'robots' => null,
    'keywords' => null,
    'themeColor' => '#EFF0FE',
    'publishedTime' => null,
    'modifiedTime' => null,
    'expirationTime' => null,
    'author' => null,
    'section' => null,
    'tags' => null,
    'isHome' => false,
])

@php
    $seoArray = is_array($seo) ? $seo : [];

    $pickString = static function (mixed $prop, string $key, mixed $default = ''): string {
        $candidate = $prop ?? ($seoArray[$key] ?? $default);
        if (! is_scalar($candidate)) {
            return '';
        }

        return trim((string) $candidate);
    };

    $siteName = trim((string) config('seo.site_name', 'MediCore Hospital'));
    $rawTitle = $pickString($title, 'title', $siteName);
    $isHomePage = (bool) ($isHome || ($seoArray['is_home'] ?? false));

    if ($rawTitle === '') {
        $formattedTitle = $siteName;
    } elseif ($isHomePage || str_contains($rawTitle, $siteName)) {
        $formattedTitle = $rawTitle;
    } else {
        $formattedTitle = "{$rawTitle} | {$siteName}";
    }

    $ogTitle = $pickString(null, 'og_title', $formattedTitle);
    if ($ogTitle === '') {
        $ogTitle = $formattedTitle;
    }

    $resolvedDescription = trim(strip_tags($pickString($description, 'description', config('seo.default_description', ''))));
    $resolvedCanonical = $pickString($canonical, 'canonical', url()->current());
    $resolvedRobots = $pickString($robots, 'robots', 'index, follow');
    if ($resolvedRobots === '') {
        $resolvedRobots = 'index, follow';
    }
    $resolvedKeywords = $pickString($keywords, 'keywords', '');
    $resolvedThemeColor = $pickString($themeColor, 'theme_color', '#EFF0FE');
    $resolvedType = $pickString($type, 'type', 'website');
    if ($resolvedType === '') {
        $resolvedType = 'website';
    }

    $rawImage = $pickString($image, 'image', config('seo.default_image', 'images/medicore/og-preview.jpg'));
    if ($rawImage === '') {
        $resolvedImageUrl = '';
    } elseif (preg_match('/^https?:\/\//i', $rawImage) === 1) {
        $resolvedImageUrl = $rawImage;
    } else {
        $resolvedImageUrl = asset(ltrim($rawImage, '/'));
    }

    $forceHttps = app()->environment('production') || str_starts_with((string) config('app.url'), 'https://');
    $secureImageUrl = '';
    if ($resolvedImageUrl !== '' && ($forceHttps || str_starts_with($resolvedImageUrl, 'https://'))) {
        $secureImageUrl = preg_replace('/^http:\/\//i', 'https://', $resolvedImageUrl) ?? $resolvedImageUrl;
    }

    $resolvedImageType = $pickString($imageType, 'image_type', config('seo.default_image_type', 'image/jpeg'));
    $resolvedImageWidth = (int) ($imageWidth ?? ($seoArray['image_width'] ?? config('seo.default_image_width', 1200)));
    $resolvedImageHeight = (int) ($imageHeight ?? ($seoArray['image_height'] ?? config('seo.default_image_height', 630)));
    $resolvedImageAlt = $pickString($imageAlt, 'image_alt', config('seo.default_image_alt', ''));

    $resolvedLocale = $pickString($locale, 'locale', config('seo.locale', 'en_US'));
    $rawAlternates = $localeAlternates ?? ($seoArray['locale_alternates'] ?? config('seo.locale_alternates', []));
    if (is_string($rawAlternates)) {
        $rawAlternates = explode(',', $rawAlternates);
    }
    $resolvedLocaleAlternates = is_array($rawAlternates)
        ? array_values(array_filter(array_map('trim', array_filter($rawAlternates, 'is_scalar')), static fn (string $v): bool => $v !== ''))
        : [];

    $resolvedAudio = $pickString($audio, 'audio', '');
    $resolvedVideo = $pickString($video, 'video', '');

    $resolvedTwitterCard = $pickString($twitterCard, 'twitter_card', 'summary_large_image');
    if ($resolvedTwitterCard === '') {
        $resolvedTwitterCard = 'summary_large_image';
    }

    $normalizeHandle = static function (string $handle): string {
        $trimmed = ltrim(trim($handle), '@');

        return $trimmed === '' ? '' : "@{$trimmed}";
    };

    $resolvedTwitterSite = $normalizeHandle($pickString($twitterSite, 'twitter_site', config('seo.twitter_site', '')));
    $resolvedTwitterCreator = $normalizeHandle($pickString($twitterCreator, 'twitter_creator', config('seo.twitter_creator', '')));

    $resolvedPublishedTime = $pickString($publishedTime, 'published_time', '');
    $resolvedModifiedTime = $pickString($modifiedTime, 'modified_time', '');
    $resolvedExpirationTime = $pickString($expirationTime, 'expiration_time', '');
    $resolvedAuthor = $pickString($author, 'author', config('seo.default_article_author', 'https://github.com/MLikhon2003'));
    $resolvedSection = $pickString($section, 'section', '');

    $rawTags = $tags ?? ($seoArray['tags'] ?? []);
    $resolvedTags = is_array($rawTags)
        ? array_values(array_filter(array_map('trim', array_filter($rawTags, 'is_scalar')), static fn (string $v): bool => $v !== ''))
        : [];
@endphp

<title>{{ $formattedTitle }}</title>
<meta name="title" content="{{ $formattedTitle }}">
@if ($resolvedThemeColor !== '')
<meta name="theme-color" content="{{ $resolvedThemeColor }}">
@endif
@if ($resolvedDescription !== '')
<meta name="description" content="{{ $resolvedDescription }}">
@endif
@if ($resolvedKeywords !== '')
<meta name="keywords" content="{{ $resolvedKeywords }}">
@endif
@if ($resolvedCanonical !== '')
<link rel="canonical" href="{{ $resolvedCanonical }}">
@endif
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
@if (is_file(public_path('apple-touch-icon.png')))
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
@endif
<meta name="robots" content="{{ $resolvedRobots }}">

<meta property="og:title" content="{{ $ogTitle }}">
@if ($resolvedDescription !== '')
<meta property="og:description" content="{{ $resolvedDescription }}">
@endif
@if ($resolvedImageUrl !== '')
<meta property="og:image" content="{{ $resolvedImageUrl }}">
@endif
@if ($resolvedCanonical !== '')
<meta property="og:url" content="{{ $resolvedCanonical }}">
@endif
<meta property="og:type" content="{{ $resolvedType }}">
@if ($siteName !== '')
<meta property="og:site_name" content="{{ $siteName }}">
@endif
@if ($secureImageUrl !== '' && str_starts_with($secureImageUrl, 'https://'))
<meta property="og:image:secure_url" content="{{ $secureImageUrl }}">
@endif
@if ($resolvedImageType !== '' && $resolvedImageUrl !== '')
<meta property="og:image:type" content="{{ $resolvedImageType }}">
@endif
@if ($resolvedImageWidth > 0 && $resolvedImageUrl !== '')
<meta property="og:image:width" content="{{ $resolvedImageWidth }}">
@endif
@if ($resolvedImageHeight > 0 && $resolvedImageUrl !== '')
<meta property="og:image:height" content="{{ $resolvedImageHeight }}">
@endif
@if ($resolvedImageAlt !== '' && $resolvedImageUrl !== '')
<meta property="og:image:alt" content="{{ $resolvedImageAlt }}">
@endif
@if ($resolvedLocale !== '')
<meta property="og:locale" content="{{ $resolvedLocale }}">
@endif
@foreach ($resolvedLocaleAlternates as $altLocale)
<meta property="og:locale:alternate" content="{{ $altLocale }}">
@endforeach
@if ($resolvedAudio !== '')
<meta property="og:audio" content="{{ $resolvedAudio }}">
@endif
@if ($resolvedVideo !== '')
<meta property="og:video" content="{{ $resolvedVideo }}">
@endif

<meta name="twitter:card" content="{{ $resolvedTwitterCard }}">
@if ($resolvedCanonical !== '')
<meta name="twitter:url" content="{{ $resolvedCanonical }}">
@endif
<meta name="twitter:title" content="{{ $ogTitle }}">
@if ($resolvedDescription !== '')
<meta name="twitter:description" content="{{ $resolvedDescription }}">
@endif
@if ($resolvedImageUrl !== '')
<meta name="twitter:image" content="{{ $resolvedImageUrl }}">
@endif
@if ($resolvedImageAlt !== '' && $resolvedImageUrl !== '')
<meta name="twitter:image:alt" content="{{ $resolvedImageAlt }}">
@endif
@if ($resolvedTwitterSite !== '')
<meta name="twitter:site" content="{{ $resolvedTwitterSite }}">
@endif
@if ($resolvedTwitterCreator !== '')
<meta name="twitter:creator" content="{{ $resolvedTwitterCreator }}">
@endif

@if ($resolvedType === 'article')
@if ($resolvedPublishedTime !== '')
<meta property="article:published_time" content="{{ $resolvedPublishedTime }}">
@endif
@if ($resolvedModifiedTime !== '')
<meta property="article:modified_time" content="{{ $resolvedModifiedTime }}">
@endif
@if ($resolvedExpirationTime !== '')
<meta property="article:expiration_time" content="{{ $resolvedExpirationTime }}">
@endif
@if ($resolvedAuthor !== '')
<meta property="article:author" content="{{ $resolvedAuthor }}">
@endif
@if ($resolvedSection !== '')
<meta property="article:section" content="{{ $resolvedSection }}">
@endif
@foreach ($resolvedTags as $articleTag)
<meta property="article:tag" content="{{ $articleTag }}">
@endforeach
@endif
