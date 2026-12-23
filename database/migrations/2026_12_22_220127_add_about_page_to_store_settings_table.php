<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Página "Sobre nosotros" de la tienda: historia y fotos.
     * Todo opcional: vacío = se usa el texto o la foto original (ver StoreSetting).
     */
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->text('about_story')->nullable();
            $table->string('about_hero_image_path')->nullable();
            $table->string('about_story_image_path')->nullable();
            $table->string('about_curation_image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['about_story', 'about_hero_image_path', 'about_story_image_path', 'about_curation_image_path']);
        });
    }
};
