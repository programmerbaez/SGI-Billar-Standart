<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('width')->default(1200);
            $table->unsignedInteger('height')->default(800);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX planos_unico_activo ON planos (active) WHERE active = 1');
        Schema::create('zonas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('planos')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('x');
            $table->unsignedInteger('y');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('rotation')->default(0);
            $table->unsignedInteger('z_index')->default(0);
            $table->boolean('locked')->default(false);
            $table->timestamps();
            $table->index(['plan_id', 'z_index']);
        });
        Schema::create('elementos_plano', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('planos')->cascadeOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('zonas')->nullOnDelete();
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->restrictOnDelete();
            $table->string('type');
            $table->string('label')->nullable();
            $table->unsignedInteger('x');
            $table->unsignedInteger('y');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('rotation')->default(0);
            $table->unsignedInteger('z_index')->default(0);
            $table->boolean('locked')->default(false);
            $table->string('color')->nullable();
            $table->timestamps();
            $table->index(['plan_id', 'z_index']);
        });
        DB::statement('CREATE UNIQUE INDEX elementos_plano_mesa_unica ON elementos_plano (plan_id, mesa_id) WHERE mesa_id IS NOT NULL');
        $planId = DB::table('planos')->insertGetId([
            'name' => 'Plano principal', 'width' => 1200, 'height' => 800, 'version' => 1,
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $mesas = DB::table('mesas')->orderBy('id')->get();
        $columns = 5;
        $rows = max(1, (int) ceil($mesas->count() / $columns));
        $height = max(800, 60 + $rows * 180);
        DB::table('planos')->where('id', $planId)->update(['height' => $height]);
        foreach ($mesas as $index => $mesa) {
            DB::table('elementos_plano')->insert([
                'plan_id' => $planId, 'mesa_id' => $mesa->id, 'type' => 'mesa',
                'label' => $mesa->nombre, 'x' => 30 + ($index % 5) * 220,
                'y' => 30 + intdiv($index, 5) * 180, 'width' => 180, 'height' => 120,
                'rotation' => 0, 'z_index' => $index, 'locked' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('elementos_plano');
        Schema::dropIfExists('zonas');
        Schema::dropIfExists('planos');
    }
};
