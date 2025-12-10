<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;

        Locale::firstOrCreate(['code' => 'en'], ['name' => 'English', 'is_active' => true]);
        Locale::firstOrCreate(['code' => 'fr'], ['name' => 'French', 'is_active' => true]);
    }

    public function test_can_create_translation(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', [
                'key' => 'welcome.message',
                'value' => 'Welcome to our application',
                'locale' => 'en',
                'tags' => ['web', 'mobile'],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'key',
                'value',
                'locale',
                'tags',
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'welcome.message',
            'value' => 'Welcome to our application',
        ]);
    }

    public function test_can_list_translations(): void
    {
        $enLocale = Locale::where('code', 'en')->first();
        Translation::factory()->count(5)->create(['locale_id' => $enLocale->id]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'current_page',
            ]);
    }

    public function test_can_search_translations_by_key(): void
    {
        $enLocale = Locale::where('code', 'en')->first();
        Translation::factory()->create(['locale_id' => $enLocale->id, 'key' => 'welcome.message']);
        Translation::factory()->create(['locale_id' => $enLocale->id, 'key' => 'goodbye.message']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?key=welcome');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_translations_by_locale(): void
    {
        $enLocale = Locale::where('code', 'en')->first();
        $frLocale = Locale::where('code', 'fr')->first();

        Translation::factory()->create(['locale_id' => $enLocale->id]);
        Translation::factory()->create(['locale_id' => $frLocale->id]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?locale=en');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_translations_by_tags(): void
    {
        $enLocale = Locale::where('code', 'en')->first();
        $tag = Tag::factory()->create(['slug' => 'web']);
        $translation = Translation::factory()->create(['locale_id' => $enLocale->id]);
        $translation->tags()->attach($tag->id);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?tags=web');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_update_translation(): void
    {
        $enLocale = Locale::where('code', 'en')->first();
        $translation = Translation::factory()->create(['locale_id' => $enLocale->id]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/translations/{$translation->id}", [
                'value' => 'Updated value',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'value' => 'Updated value',
        ]);
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/translations/{$translation->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_returns_404_for_nonexistent_translation(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/99999');

        $response->assertStatus(404);
    }

    public function test_validation_errors_on_invalid_data(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', [
                'key' => '',
                'value' => '',
            ]);

        $response->assertStatus(422);
    }
}

