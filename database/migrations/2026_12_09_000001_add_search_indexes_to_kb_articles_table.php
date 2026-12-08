<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD §9.1 and NFR-07: the KB search columns, added once we moved to
 * PostgreSQL. Needs the pgvector extension (see compose.yaml).
 *
 * - `embedding`: 1,024 dimensions (Qwen3-Embedding-0.6B, §6.5), filled in
 *   Phase 6. HNSW with cosine distance, the measure the reply agent uses.
 * - Full-text: a GIN index on to_tsvector('english', title) ||
 *   to_tsvector('english', body). Queries must use the same expression to hit
 *   it, which `whereFullText(['title', 'body'])` does.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::table('kb_articles', function (Blueprint $table) {
            $table->vector('embedding', 1024)->nullable();
            $table->vectorIndex('embedding');
            $table->fullText(['title', 'body'])->language('english');
        });
    }

    public function down(): void
    {
        Schema::table('kb_articles', function (Blueprint $table) {
            $table->dropFullText(['title', 'body']);
            $table->dropIndex(['embedding']);
            $table->dropColumn('embedding');
        });
    }
};
