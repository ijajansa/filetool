<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WebsiteSettings
{
    public const ASSET_DIRECTORY = 'website-assets';

    public const ASSET_PATTERN = '[0-9a-f-]{36}\.(?:png|jpg|webp|ico)';

    public const ASSET_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/vnd.microsoft.icon',
    ];

    public static function current(): array
    {
        $attributes = request()->attributes;
        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, self::fromDatabase(DB::table('website_settings')->where('id', 1)->value('content')));
        }

        return $attributes->get(self::class);
    }

    public static function fromDatabase(?string $content): array
    {
        return array_replace(config('website.defaults'), $content ? json_decode($content, true, flags: JSON_THROW_ON_ERROR) : []);
    }

    public static function assetUrl(string $type, array $website): string
    {
        if (filled($website[$type])) {
            return route('website.asset', ['asset' => $website[$type]]);
        }

        return asset($type === 'logo' ? 'images/filetool-mark.png' : 'favicon.ico');
    }

    public static function hasContact(array $website): bool
    {
        return filled($website['contact_email']) || filled($website['contact_phone']) || filled($website['contact_address']);
    }

    public static function navigation(array $website, string $location): array
    {
        return array_filter($website[$location.'_links'], fn (array $link): bool => match ($link['url']) {
            '/#featured' => $website['show_featured'],
            '/#categories' => $website['show_categories'],
            default => true,
        });
    }

    public static function validLink(string $value, bool $allowRelative = true): bool
    {
        if (str_contains($value, '\\') || preg_match('/[\x00-\x20\x7f]/', $value)) {
            return false;
        }

        if ($allowRelative && str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https'
            && parse_url($value, PHP_URL_USER) === null && parse_url($value, PHP_URL_PASS) === null;
    }
}
