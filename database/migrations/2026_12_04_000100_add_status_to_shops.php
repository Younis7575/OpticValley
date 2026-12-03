<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $t) {
            // pending = signed up on the website, waiting for admin review
            $t->string('status', 20)->default('approved')->after('is_active')->index();
            $t->string('rejection_reason', 500)->nullable()->after('status');
            $t->timestamp('reviewed_at')->nullable()->after('rejection_reason');
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['status', 'rejection_reason', 'reviewed_at']));
    }
};
