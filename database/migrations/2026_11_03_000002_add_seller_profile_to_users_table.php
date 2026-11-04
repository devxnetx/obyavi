<?php

use Database\Seeders\DemoSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->text('about')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('cover')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->unsignedSmallInteger('member_since_year')->nullable();
        });

        $cityId = DB::table('cities')->where('slug', 'sofia')->value('id');

        DB::table('users')->where('email', 'demo@obyavi.test')->update([
            ...DemoSeeder::profile($cityId),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('city_id');
            $table->dropColumn([
                'slug',
                'about',
                'website',
                'address',
                'cover',
                'is_verified',
                'verified_at',
                'member_since_year',
            ]);
        });
    }
};
