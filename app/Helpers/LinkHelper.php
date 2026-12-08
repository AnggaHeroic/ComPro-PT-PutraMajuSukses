<?php

namespace App\Helpers;

class LinkHelper
{
    public static function telHref(string $phone): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
    }

    public static function mapsSearchUrl(string $query): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query);
    }

    public static function mapsEmbedUrl(string $query): string
    {
        return 'https://www.google.com/maps?q='.rawurlencode($query).'&output=embed';
    }
}
