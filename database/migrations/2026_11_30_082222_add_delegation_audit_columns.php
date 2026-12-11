<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_histories', function (Blueprint $table) {
            // Atasan yang diwakili; kosong bila bertindak langsung. approved_by tetap pelaku sebenarnya.
            $table->foreignId('on_behalf_of_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delegation_id')->nullable()->constrained('approval_delegations')->nullOnDelete();
        });

        Schema::table('attendance_requests', function (Blueprint $table) {
            // Pelaku sebenarnya; delegation_id terisi bila bertindak atas nama approver via delegasi.
            $table->foreignId('acted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delegation_id')->nullable()->constrained('approval_delegations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delegation_id');
            $table->dropConstrainedForeignId('acted_by_id');
        });

        Schema::table('approval_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delegation_id');
            $table->dropConstrainedForeignId('on_behalf_of_id');
        });
    }
};
