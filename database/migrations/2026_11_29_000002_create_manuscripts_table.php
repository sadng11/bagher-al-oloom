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
        Schema::create('manuscripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manuscript_category_id')
                ->constrained('manuscript_categories')
                ->cascadeOnDelete();
            $table->string('title', 500);
            $table->string('author_name', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('external_url', 1000)->nullable();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('downloads')->default(0);
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('published')->default(true)->index();
            $table->timestamps();

            $table->index(['manuscript_category_id', 'published', 'sort_order'], 'manuscripts_category_pub_sort_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscripts');
    }
};
