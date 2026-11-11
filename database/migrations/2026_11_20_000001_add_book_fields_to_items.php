<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Book shop: an item is a book
        Schema::table('items', function (Blueprint $table) {
            $table->string('author')->nullable()->after('name');
            $table->string('publisher')->nullable()->after('author');
            $table->string('language', 40)->nullable()->after('publisher');   // English, Japanese, Myanmar …
            $table->string('level', 20)->nullable()->after('language');       // JLPT N5–N1, CEFR A1–C2
            $table->unsignedSmallInteger('published_year')->nullable()->after('level');
            $table->string('shelf', 50)->nullable()->after('published_year'); // where it stands in the shop
            $table->index('author');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['author']);
            $table->dropColumn(['author', 'publisher', 'language', 'level', 'published_year', 'shelf']);
        });
    }
};
