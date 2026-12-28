<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->string('vtb_registry_status')->default('PENDING')->after('type');
            $table->timestamp('vtb_registry_sent_at')->nullable()->after('vtb_registry_status');
            $table->text('vtb_registry_error')->nullable()->after('vtb_registry_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn(['vtb_registry_status', 'vtb_registry_sent_at', 'vtb_registry_error']);
        });
    }
};