<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('purchases')->select('item_id')->groupBy('item_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('同じ商品の注文が複数あります。既存の取引履歴を確認してください。');
        }
        Schema::table('purchases', function (Blueprint $table) {
            $table->unique('item_id');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['item_id']);
        });
    }
};
