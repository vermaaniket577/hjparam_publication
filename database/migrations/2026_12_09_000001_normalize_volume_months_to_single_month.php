<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('volumes') || !Schema::hasColumn('volumes', 'month')) {
            return;
        }

        $map = [
            'Jan - Feb' => 'January',
            'January - February' => 'January',
            'Mar - Apr' => 'March',
            'March - April' => 'March',
            'May - Jun' => 'May',
            'May - June' => 'May',
            'Jul - Aug' => 'July',
            'July - August' => 'July',
            'Sep - Oct' => 'September',
            'September - October' => 'September',
            'Nov - Dec' => 'November',
            'November - December' => 'November',
            'Jan - Mar (Q1)' => 'January',
            'Apr - Jun (Q2)' => 'April',
            'Jul - Sep (Q3)' => 'July',
            'Oct - Dec (Q4)' => 'October',
            'Jan - Jun' => 'January',
            'Jul - Dec' => 'July',
        ];

        foreach ($map as $old => $new) {
            DB::table('volumes')->where('month', $old)->update(['month' => $new]);
        }
    }

    public function down(): void
    {
        // One-way normalization from bi-monthly/quarterly labels to single month
    }
};
