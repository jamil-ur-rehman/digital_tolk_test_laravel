<?php

namespace Tests\Unit;

use App\Contracts\TranslationServiceInterface;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    private TranslationServiceInterface $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(TranslationServiceInterface::class);
    }

    public function test_can_create_translation(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);

        $translation = $this->service->create([
            'key' => 'test.key',
            'value' => 'Test Value',
            'locale' => 'en',
        ]);

        $this->assertInstanceOf(Translation::class, $translation);
        $this->assertEquals('test.key', $translation->key);
        $this->assertEquals('Test Value', $translation->value);
    }

    public function test_can_create_translation_with_tags(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);

        $translation = $this->service->create([
            'key' => 'test.key',
            'value' => 'Test Value',
            'locale' => 'en',
            'tags' => ['web', 'mobile'],
        ]);

        $this->assertCount(2, $translation->tags);
    }

    public function test_can_update_translation(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);
        $translation = Translation::factory()->create(['locale_id' => $locale->id]);

        $updated = $this->service->update($translation, [
            'value' => 'Updated Value',
        ]);

        $this->assertEquals('Updated Value', $updated->value);
    }

    public function test_can_find_translation(): void
    {
        $translation = Translation::factory()->create();

        $found = $this->service->find($translation->id);

        $this->assertNotNull($found);
        $this->assertEquals($translation->id, $found->id);
    }

    public function test_can_delete_translation(): void
    {
        $translation = Translation::factory()->create();

        $result = $this->service->delete($translation);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_search_translations(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);
        Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'welcome.message',
        ]);
        Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'goodbye.message',
        ]);

        $results = $this->service->search(['key' => 'welcome']);

        $this->assertCount(1, $results->items());
    }

    public function test_can_find_by_key_and_locale(): void
    {
        $locale = Locale::factory()->create(['code' => 'en']);
        $translation = Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'test.key',
        ]);

        $found = $this->service->findByKeyAndLocale('test.key', 'en');

        $this->assertNotNull($found);
        $this->assertEquals($translation->id, $found->id);
    }
}

