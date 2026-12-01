<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegator_id')->constrained('users')->cascadeOnDelete(); // atasan yang mendelegasikan
            $table->foreignId('delegate_id')->constrained('users')->cascadeOnDelete();  // penerima delegasi
            $table->date('start_date');
            $table->date('end_date'); // inklusif
            $table->string('reason')->nullable();
            $table->timestamp('revoked_at')->nullable(); // pembatalan dini; baris tidak pernah dihapus (audit)
            $table->timestamps();

            // "Delegasi aktif untuk user X pada tanggal T" dipakai di halaman approval
            $table->index(['delegate_id', 'start_date', 'end_date']);
            $table->index(['delegator_id', 'start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_delegations');
    }
};
