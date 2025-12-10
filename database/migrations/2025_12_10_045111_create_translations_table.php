<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('locale_id')->constrained()->onDelete('cascade');
            $table->string('key', 255);
            $table->text('value');
            $table->timestamps();

            $table->unique(['locale_id', 'key']);
            $table->index('key');
            $table->index('locale_id');
            
            // Fulltext index only for MySQL/PostgreSQL (not supported in SQLite)
            $connection = Schema::getConnection()->getDriverName();
            if (in_array($connection, ['mysql', 'pgsql'])) {
                $table->fullText('value');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
