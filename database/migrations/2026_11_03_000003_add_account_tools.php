<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('subscribe_price_digest')->default(false);
            $table->boolean('subscribe_new_listings_digest')->default(false);
            $table->boolean('subscribe_news')->default(false);
        });

        Schema::create('search_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('url', 1000);
            $table->char('url_hash', 64);
            $table->timestamp('searched_at');
            $table->timestamps();

            $table->unique(['user_id', 'url_hash']);
            $table->index(['user_id', 'searched_at']);
        });

        Schema::create('user_api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('key_prefix', 12)->unique();
            $table->char('key_hash', 64);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_api_keys');
        Schema::dropIfExists('search_histories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'subscribe_price_digest',
                'subscribe_new_listings_digest',
                'subscribe_news',
            ]);
        });
    }
};
