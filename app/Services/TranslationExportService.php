<?php

namespace App\Services;

use App\Contracts\TranslationExportServiceInterface;
use App\Models\Locale;
use App\Models\Tag;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationExportService implements TranslationExportServiceInterface
{
    private const CACHE_TTL = 3600; // 1 hour

    public function export(?string $locale = null, ?array $tags = null): array
    {
        $cacheKey = $this->getCacheKey($locale, $tags);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($locale, $tags) {
            return $this->buildExport($locale, $tags);
        });
    }

    private function buildExport(?string $locale = null, ?array $tags = null): array
    {
        $query = DB::table('translations')
            ->join('locales', 'translations.locale_id', '=', 'locales.id')
            ->select(
                'translations.key',
                'translations.value',
                'locales.code as locale'
            )
            ->where('locales.is_active', true);

        if ($locale) {
            $query->where('locales.code', $locale);
        }

        if ($tags && count($tags) > 0) {
            $query->whereIn('translations.id', function ($subQuery) use ($tags) {
                $subQuery->select('translation_id')
                    ->from('translation_tag')
                    ->join('tags', 'translation_tag.tag_id', '=', 'tags.id')
                    ->whereIn('tags.slug', $tags);
            });
        }

        $translations = $query->get();

        $result = [];

        foreach ($translations as $translation) {
            if (! isset($result[$translation->locale])) {
                $result[$translation->locale] = [];
            }
            $result[$translation->locale][$translation->key] = $translation->value;
        }

        return $result;
    }

    private function getCacheKey(?string $locale = null, ?array $tags = null): string
    {
        $parts = ['translations_export'];
        if ($locale) {
            $parts[] = 'locale_'.$locale;
        }
        if ($tags && count($tags) > 0) {
            sort($tags);
            $parts[] = 'tags_'.implode('_', $tags);
        }

        return implode('_', $parts);
    }
}

