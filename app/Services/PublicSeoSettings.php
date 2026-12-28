<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\QueryException;

class PublicSeoSettings
{
    public const PAGES = [
        'home' => 'home',
        'solutions' => 'public.solutions',
        'fleet' => 'public.solutions.fleet',
        'technical_visit' => 'public.technical-visit',
        'nearby' => 'public.nearby.index',
        'pricing' => 'public.tarifs',
        'contact' => 'public.contact',
        'legal' => 'public.legal',
        'privacy' => 'public.privacy',
    ];

    public const LOCALES = ['fr', 'en'];

    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function forRoute(?string $route, string $locale): ?array
    {
        $page = array_search($route, self::PAGES, true);
        if ($page === false) {
            return null;
        }

        $defaults = $this->defaults($page, $locale);
        try {
            if ($page === 'pricing' && ! $this->subscriptions->salesEnabled()) {
                return __('subscription_sales.catalog_seo', locale: $locale);
            }

            $stored = $this->overrides($page)[$locale] ?? [];
        } catch (QueryException) {
            // The public site can still show its published defaults if settings storage is unavailable.
            return $defaults;
        }

        return is_array($stored)
            ? array_filter($stored, fn ($value) => is_string($value) && $value !== '') + $defaults
            : $defaults;
    }

    public function defaults(string $page, string $locale): array
    {
        return __('seo.'.$page, locale: $locale);
    }

    public function overrides(string $page): array
    {
        $stored = Setting::get('seo.page.'.$page, '{}');
        $metadata = is_string($stored) ? json_decode($stored, true) : null;

        return is_array($metadata) ? $metadata : [];
    }

    public function save(string $page, array $metadata): void
    {
        Setting::set('seo.page.'.$page, json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'seo', 'json');
    }
}
