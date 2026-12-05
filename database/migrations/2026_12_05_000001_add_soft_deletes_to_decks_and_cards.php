<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trash: deleting a deck or card now sets deleted_at instead of removing the row,
 * so it can be restored from the Trash page (or deleted forever from there).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decks', function (Blueprint $table) {
            $table->softDeletes();
            $table->index(['user_id', 'deleted_at']); // the user's trash
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->softDeletes();
            $table->index(['deck_id', 'deleted_at']); // trashed cards per deck
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropIndex(['deck_id', 'deleted_at']);
            $table->dropSoftDeletes();
        });

        Schema::table('decks', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'deleted_at']);
            $table->dropSoftDeletes();
        });
    }
};
