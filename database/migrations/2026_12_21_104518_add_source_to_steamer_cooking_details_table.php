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
        Schema::table('steamer_cooking_details', function (Blueprint $table) {
            $table->string('source_type', 50)->nullable()->after('production_code');
            $table->uuid('source_uuid')->nullable()->after('source_type');
            $table->index(['source_type', 'source_uuid']);
        });
    }

    public function down(): void
    {
        Schema::table('steamer_cooking_details', function (Blueprint $table) {
            $table->dropIndex(['source_type', 'source_uuid']);
            $table->dropColumn(['source_type', 'source_uuid']);
        });
    }
};
