<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PopulateTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:populate {count=100000 : Number of translations to create}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate database with test translations (default: 100,000)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->argument('count');
        $this->info("Creating {$count} translations...");

        $locales = Locale::pluck('id')->toArray();
        $tags = Tag::pluck('id')->toArray();

        if (empty($locales)) {
            $this->error('No locales found. Please run: php artisan db:seed');
            return 1;
        }

        $batchSize = 1000;
        $batches = ceil($count / $batchSize);
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($batch = 0; $batch < $batches; $batch++) {
            $currentBatchSize = min($batchSize, $count - ($batch * $batchSize));
            $translations = [];

            for ($i = 0; $i < $currentBatchSize; $i++) {
                $translations[] = [
                    'locale_id' => $locales[array_rand($locales)],
                    'key' => 'translation.key.'.uniqid().'.'.$i,
                    'value' => 'Translation value '.uniqid(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('translations')->insert($translations);
            $bar->advance($currentBatchSize);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Successfully created {$count} translations!");

        // Attach random tags to translations
        $this->info('Attaching tags to translations...');
        $translationIds = Translation::pluck('id')->toArray();
        $tagRelations = [];

        foreach ($translationIds as $translationId) {
            $randomTags = array_rand($tags, min(rand(1, 3), count($tags)));
            if (!is_array($randomTags)) {
                $randomTags = [$randomTags];
            }
            foreach ($randomTags as $tagIndex) {
                $tagRelations[] = [
                    'translation_id' => $translationId,
                    'tag_id' => $tags[$tagIndex],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert in batches
        $tagBatchSize = 5000;
        foreach (array_chunk($tagRelations, $tagBatchSize) as $chunk) {
            DB::table('translation_tag')->insert($chunk);
        }

        $this->info('Tags attached successfully!');

        return 0;
    }
}
