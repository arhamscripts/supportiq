<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_suggestion_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_suggestion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kb_article_id')->index()->constrained()->cascadeOnDelete();

            $table->unique(['ai_suggestion_id', 'kb_article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_suggestion_sources');
    }
};
