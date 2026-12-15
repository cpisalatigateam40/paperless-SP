<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_detail_prods', function (Blueprint $t) {
            $t->string('source_type', 50)->nullable()->after('prod_code');
            $t->uuid('source_uuid')->nullable()->after('source_type');
            $t->index(['source_type', 'source_uuid']);
        });
    }

    public function down(): void
    {
        Schema::table('item_detail_prods', function (Blueprint $t) {
            $t->dropIndex(['source_type', 'source_uuid']);
            $t->dropColumn(['source_type', 'source_uuid']);
        });
    }
};
