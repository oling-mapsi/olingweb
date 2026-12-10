<?php

namespace App\Service\Analytics;

use Symfony\Component\HttpFoundation\Request;

final class CookieConsent
{
    public const COOKIE_NAME = 'oling_cookie_consent';

    public static function allowsAnalytics(Request $request): bool
    {
        return $request->cookies->get(self::COOKIE_NAME) === 'all';
    }
}
