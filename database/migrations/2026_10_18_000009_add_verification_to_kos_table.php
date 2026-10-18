<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('verified')->after('status');
            $table->timestamp('verified_at')->nullable()->after('verification_status');
            $table->text('rejection_note')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->dropColumn([
                'verification_status',
                'verified_at',
                'rejection_note',
            ]);
        });
    }
};
