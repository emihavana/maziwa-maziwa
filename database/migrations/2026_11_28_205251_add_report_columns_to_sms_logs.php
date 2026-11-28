<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('sms_logs', function (Blueprint $table) {
        $table->unsignedBigInteger('collection_id')->nullable()->index();
        $table->string('farmer_id', 20)->nullable();
        $table->string('farmer_name')->nullable();
        $table->string('route_name')->nullable();
    });
}

public function down(): void
{
    Schema::table('sms_logs', function (Blueprint $table) {
        $table->dropColumn(['collection_id', 'farmer_id', 'farmer_name', 'route_name']);
    });
}
};