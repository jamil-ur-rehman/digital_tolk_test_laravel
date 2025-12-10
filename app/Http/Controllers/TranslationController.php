<?php

namespace App\Http\Controllers;

use App\Contracts\TranslationServiceInterface;
use App\Models\Translation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationServiceInterface $translationService
    ) {
    }

    /**
     * Display a listing of the resource.
     *
     * @OA\Get(
     *     path="/api/translations",
     *     summary="List translations with filters",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="key", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="locale", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="content", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="tags", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['key', 'locale', 'content', 'tags', 'per_page']);

        if (isset($filters['tags']) && is_string($filters['tags'])) {
            $filters['tags'] = explode(',', $filters['tags']);
        }

        $translations = $this->translationService->search($filters);

        return response()->json($translations);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @OA\Post(
     *     path="/api/translations",
     *     summary="Create a new translation",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"key", "value", "locale"},
     *             @OA\Property(property="key", type="string", example="welcome.message"),
     *             @OA\Property(property="value", type="string", example="Welcome to our application"),
     *             @OA\Property(property="locale", type="string", example="en"),
     *             @OA\Property(property="tags", type="array", @OA\Items(type="string"), example={"mobile", "web"})
     *         )
     *     ),
     *     @OA\Response(response=201, description="Translation created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'required|string',
            'locale' => 'required|string|exists:locales,code',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
        ]);

        $translation = $this->translationService->create($validated);

        return response()->json($translation, 201);
    }

    /**
     * Display the specified resource.
     *
     * @OA\Get(
     *     path="/api/translations/{id}",
     *     summary="Get a translation by ID",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success"),
     *     @OA\Response(response=404, description="Translation not found")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (! $translation) {
            return response()->json(['message' => 'Translation not found'], 404);
        }

        return response()->json($translation);
    }

    /**
     * Update the specified resource in storage.
     *
     * @OA\Put(
     *     path="/api/translations/{id}",
     *     summary="Update a translation",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="key", type="string", example="welcome.message"),
     *             @OA\Property(property="value", type="string", example="Welcome to our application"),
     *             @OA\Property(property="locale", type="string", example="en"),
     *             @OA\Property(property="tags", type="array", @OA\Items(type="string"), example={"mobile", "web"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="Translation updated"),
     *     @OA\Response(response=404, description="Translation not found")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (! $translation) {
            return response()->json(['message' => 'Translation not found'], 404);
        }

        $validated = $request->validate([
            'key' => 'sometimes|string|max:255',
            'value' => 'sometimes|string',
            'locale' => 'sometimes|string|exists:locales,code',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
        ]);

        $translation = $this->translationService->update($translation, $validated);

        return response()->json($translation);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @OA\Delete(
     *     path="/api/translations/{id}",
     *     summary="Delete a translation",
     *     tags={"Translations"},
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Translation deleted"),
     *     @OA\Response(response=404, description="Translation not found")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $translation = $this->translationService->find($id);

        if (! $translation) {
            return response()->json(['message' => 'Translation not found'], 404);
        }

        $this->translationService->delete($translation);

        return response()->json(['message' => 'Translation deleted successfully']);
    }
}
