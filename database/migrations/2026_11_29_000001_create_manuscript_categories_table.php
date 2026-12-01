<?php

use App\Models\ManuscriptCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('manuscript_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 255);
            $table->string('short_title', 120);
            $table->boolean('is_scholar_group')->default(false)->index();
            $table->unsignedTinyInteger('sort_order')->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = array_map(static function (array $category) use ($now): array {
            return [
                'slug' => $category['slug'],
                'title' => $category['title'],
                'short_title' => $category['short_title'],
                'is_scholar_group' => $category['is_scholar_group'],
                'sort_order' => $category['sort_order'],
                'description' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, ManuscriptCategory::defaultCategories());

        DB::table('manuscript_categories')->insert($rows);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscript_categories');
    }
};
