<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For MySQL, we can modify the enum constraint directly
        Schema::table('theses', function (Blueprint $table) {
            // Modify the status column to include 'title_approved'
            $table->enum('status', ['pending', 'title_approved', 'accepted', 'rejected', 'under_revision', 'completed'])
                ->default('pending')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('theses', function (Blueprint $table) {
            // Revert to original status values
            $table->enum('status', ['pending', 'accepted', 'rejected', 'under_revision', 'completed'])
                ->default('pending')
                ->change();
        });
    }
};

