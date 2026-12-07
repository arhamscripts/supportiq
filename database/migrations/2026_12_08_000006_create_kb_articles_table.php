<?php

use App\Enums\KbArticleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The pgvector embedding column (vector 1024), its HNSW index and the
 * full-text GIN index are added in Phase 4, when we move to PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->index()->constrained('users')->nullOnDelete();
            // Restrict: a category that still has articles cannot be deleted.
            $table->foreignId('category_id')->index()->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('body');
            $table->json('tags')->nullable();
            $table->string('status', 20)->default(KbArticleStatus::Draft->value)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('embedded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_articles');
    }
};
