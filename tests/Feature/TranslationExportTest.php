<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TranslationExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;

        Cache::flush();
    }

    public function test_can_export_all_translations(): void
    {
        $enLocale = Locale::factory()->create(['code' => 'en']);
        $frLocale = Locale::factory()->create(['code' => 'fr']);

        Translation::factory()->create([
            'locale_id' => $enLocale->id,
            'key' => 'welcome',
            'value' => 'Welcome',
        ]);

        Translation::factory()->create([
            'locale_id' => $frLocale->id,
            'key' => 'welcome',
            'value' => 'Bienvenue',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/export');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'en',
                'fr',
            ]);

        $this->assertEquals('Welcome', $response->json('en.welcome'));
        $this->assertEquals('Bienvenue', $response->json('fr.welcome'));
    }

    public function test_can_export_translations_by_locale(): void
    {
        $enLocale = Locale::factory()->create(['code' => 'en']);
        $frLocale = Locale::factory()->create(['code' => 'fr']);

        Translation::factory()->create([
            'locale_id' => $enLocale->id,
            'key' => 'welcome',
            'value' => 'Welcome',
        ]);

        Translation::factory()->create([
            'locale_id' => $frLocale->id,
            'key' => 'welcome',
            'value' => 'Bienvenue',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/export?locale=en');

        $response->assertStatus(200);
        $this->assertArrayHasKey('en', $response->json());
        $this->assertArrayNotHasKey('fr', $response->json());
    }

    public function test_export_performance_is_under_500ms(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);

        // Create 1000 translations for performance test
        Translation::factory()->count(1000)->create(['locale_id' => $locale->id]);

        $startTime = microtime(true);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/export?locale=en');

        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds

        $response->assertStatus(200);
        $this->assertLessThan(500, $executionTime, "Export took {$executionTime}ms, expected < 500ms");
    }

    public function test_export_uses_cache(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);
        Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'test',
            'value' => 'Test Value',
        ]);

        Cache::flush();

        // First request - should hit database
        $response1 = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/export?locale=en');

        $response1->assertStatus(200);

        // Second request - should hit cache
        $startTime = microtime(true);
        $response2 = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/export?locale=en');
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;

        $response2->assertStatus(200);
        // Cached response should be much faster
        $this->assertLessThan(50, $executionTime, "Cached export should be < 50ms, got {$executionTime}ms");
    }
}

