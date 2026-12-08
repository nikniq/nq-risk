<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->string('mode', 10)->default('solo')->after('guest_token');
            $table->string('invite_code', 16)->nullable()->unique()->after('mode');
            $table->unsignedInteger('version')->default(0)->after('status');
            $table->json('settings')->nullable()->after('version');
            $table->json('state')->nullable()->change();
        });

        Schema::create('game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('seat');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->index();
            $table->string('name');
            $table->timestamps();

            $table->unique(['game_id', 'seat']);
            $table->unique(['game_id', 'user_id']);
            $table->unique(['game_id', 'guest_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_players');
        Schema::table('games', function (Blueprint $table) {
            $table->dropUnique(['invite_code']);
            $table->dropColumn(['mode', 'invite_code', 'version', 'settings']);
        });
    }
};
