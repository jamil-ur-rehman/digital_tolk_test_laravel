<?php

namespace App\Http\Controllers;

use App\Contracts\TranslationExportServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TranslationExportController extends Controller
{
    public function __construct(
        private readonly TranslationExportServiceInterface $exportService
    ) {
    }

    /**
     * Export translations as JSON
     *
     * @OA\Get(
     *     path="/api/translations/export",
     *     summary="Export translations as JSON for frontend",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="locale", in="query", required=false, @OA\Schema(type="string"), description="Filter by locale code"),
     *     @OA\Parameter(name="tags", in="query", required=false, @OA\Schema(type="string"), description="Comma-separated tag slugs"),
     *     @OA\Response(
     *         response=200,
     *         description="JSON export of translations",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="en", type="object", example={"key1": "value1", "key2": "value2"}),
     *             @OA\Property(property="fr", type="object", example={"key1": "valeur1", "key2": "valeur2"})
     *         )
     *     )
     * )
     */
    public function export(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => 'nullable|string|exists:locales,code',
            'tags' => 'nullable|string',
        ]);

        $locale = $request->input('locale');
        $tags = $request->input('tags') ? explode(',', $request->input('tags')) : null;

        $translations = $this->exportService->export($locale, $tags);

        $response = response()->json($translations);

        // Add CDN headers for caching
        if (config('cdn.enabled')) {
            $response->header('Cache-Control', config('cdn.headers.cache_control', 'public, max-age=3600'));
            $response->header('CDN-Cache-Control', 'public, max-age='.config('cdn.translations.cache_ttl', 3600));
        }

        return $response;
    }
}
