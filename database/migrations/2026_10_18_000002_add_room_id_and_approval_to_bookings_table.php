<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('kos_id')->constrained('rooms')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('notes');
            $table->timestamp('confirmed_at')->nullable()->after('rejection_reason');
            $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
            $table->timestamp('expires_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropColumn([
                'room_id',
                'rejection_reason',
                'confirmed_at',
                'cancelled_at',
                'expires_at',
            ]);
        });
    }
};
