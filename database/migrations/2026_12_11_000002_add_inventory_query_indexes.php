<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['transaction_id'], 'stock_movements_transaction_lookup');
            $table->index(['date', 'id'], 'stock_movements_date_lookup');
        });

        Schema::table('spare_parts', function (Blueprint $table) {
            $table->index(['category_id', 'brand', 'type'], 'spare_parts_stock_group');
            $table->index(['created_at', 'id'], 'spare_parts_created_order');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['type', 'created_at'], 'notifications_recent_type');
            $table->index('is_read');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_transaction_lookup');
            $table->dropIndex('stock_movements_date_lookup');
        });

        Schema::table('spare_parts', function (Blueprint $table) {
            $table->dropIndex('spare_parts_stock_group');
            $table->dropIndex('spare_parts_created_order');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_recent_type');
            $table->dropIndex(['is_read']);
        });
    }
};
