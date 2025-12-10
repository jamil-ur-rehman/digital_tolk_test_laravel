<?php

namespace App\Services;

use App\Contracts\TranslationServiceInterface;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationService implements TranslationServiceInterface
{
    public function create(array $data): Translation
    {
        return DB::transaction(function () use ($data) {
            $locale = Locale::where('code', $data['locale'])->firstOrFail();

            $translation = Translation::create([
                'locale_id' => $locale->id,
                'key' => $data['key'],
                'value' => $data['value'],
            ]);

            if (isset($data['tags']) && is_array($data['tags'])) {
                $tagIds = $this->getOrCreateTags($data['tags']);
                $translation->tags()->sync($tagIds);
            }

            $this->clearCache();

            return $translation->load(['locale', 'tags']);
        });
    }

    public function update(Translation $translation, array $data): Translation
    {
        return DB::transaction(function () use ($translation, $data) {
            if (isset($data['locale'])) {
                $locale = Locale::where('code', $data['locale'])->firstOrFail();
                $translation->locale_id = $locale->id;
            }

            if (isset($data['key'])) {
                $translation->key = $data['key'];
            }

            if (isset($data['value'])) {
                $translation->value = $data['value'];
            }

            $translation->save();

            if (isset($data['tags']) && is_array($data['tags'])) {
                $tagIds = $this->getOrCreateTags($data['tags']);
                $translation->tags()->sync($tagIds);
            }

            $this->clearCache();

            return $translation->load(['locale', 'tags']);
        });
    }

    public function find(int $id): ?Translation
    {
        return Translation::with(['locale', 'tags'])->find($id);
    }

    public function delete(Translation $translation): bool
    {
        $deleted = $translation->delete();
        $this->clearCache();

        return $deleted;
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = Translation::with(['locale', 'tags']);

        if (isset($filters['key'])) {
            $query->where('key', 'like', '%'.$filters['key'].'%');
        }

        if (isset($filters['locale'])) {
            $query->whereHas('locale', function ($q) use ($filters) {
                $q->where('code', $filters['locale']);
            });
        }

        if (isset($filters['content'])) {
            $query->where('value', 'like', '%'.$filters['content'].'%');
        }

        if (isset($filters['tags']) && is_array($filters['tags'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->whereIn('slug', $filters['tags']);
            });
        }

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage);
    }

    public function findByKeyAndLocale(string $key, string $localeCode): ?Translation
    {
        return Translation::whereHas('locale', function ($q) use ($localeCode) {
            $q->where('code', $localeCode);
        })->where('key', $key)->first();
    }

    private function getOrCreateTags(array $tagNames): array
    {
        $tagIds = [];

        foreach ($tagNames as $tagName) {
            $slug = \Illuminate\Support\Str::slug($tagName);
            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $tagName]
            );
            $tagIds[] = $tag->id;
        }

        return $tagIds;
    }

    private function clearCache(): void
    {
        // Clear all translation-related cache keys
        // In production, use Redis with tags for better performance
        Cache::flush();
    }
}

