<?php

namespace App\Contracts;

interface TranslationExportServiceInterface
{
    public function export(?string $locale = null, ?array $tags = null): array;
}

