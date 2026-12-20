<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->foreignId('variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_variants')
                ->nullOnDelete();
            $table->string('color')->nullable()->after('path');
            $table->boolean('is_primary')->default(false)->after('sort_order');

            $table->index(['product_id', 'color']);
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'color']);
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn(['color', 'is_primary']);
        });
    }
};
