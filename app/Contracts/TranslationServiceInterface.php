<?php

namespace App\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface TranslationServiceInterface
{
    public function create(array $data): Translation;

    public function update(Translation $translation, array $data): Translation;

    public function find(int $id): ?Translation;

    public function delete(Translation $translation): bool;

    public function search(array $filters): LengthAwarePaginator;

    public function findByKeyAndLocale(string $key, string $localeCode): ?Translation;
}

