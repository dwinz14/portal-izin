<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            // true = hari cuti dihitung semua hari kalender (akhir pekan, tanggal merah, cuti bersama ikut dihitung)
            $table->boolean('counts_calendar_days')->default(false)->after('advance_notice_days');
        });

        // Cuti melahirkan menghitung semua hari kalender (90 hari flat). Nama dicocokkan persis seperti seeder;
        DB::table('leave_types')
            ->whereRaw('LOWER(name) = ?', ['cuti melahirkan'])
            ->update(['counts_calendar_days' => true]);
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('counts_calendar_days');
        });
    }
};
