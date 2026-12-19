<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuraciones_comerciales')) {
            DB::table('configuraciones_comerciales')->where('id', 1)->update(['color_acento' => 'verde']);
        }
    }

    public function down(): void
    {
        // Preserve the user's current preference; the previous color is not known.
    }
};
