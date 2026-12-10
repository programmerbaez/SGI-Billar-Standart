<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'mesero'])->default('mesero');
            $table->boolean('activo')->default(true);
        });

        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->enum('tipo', ['billar', 'consumo']);
            $table->enum('modalidad', ['Pool', 'Tres Bandas', 'Libre'])->nullable();
            $table->enum('estado', ['libre', 'ocupada', 'por_cobrar'])->default('libre');
            $table->unsignedInteger('tarifa_partida')->default(2000);
            $table->unsignedInteger('tarifa_hora')->default(12000);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('categoria');
            foreach (['precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo'] as $campo) {
                $table->unsignedInteger($campo);
            }
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('cerrado_por')->nullable()->constrained('users');
            $table->timestamp('fecha_cierre')->nullable();
            $table->unsignedBigInteger('base_efectivo');
            $table->json('esperado')->nullable();
            $table->json('real')->nullable();
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX turno_abierto ON turnos ((1)) WHERE fecha_cierre IS NULL');

        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mesa_id')->constrained('mesas');
            $table->foreignId('user_id')->constrained();
            $table->timestamp('fecha_apertura');
            $table->timestamp('fecha_cierre')->nullable();
            $table->enum('estado', ['abierta', 'por_cobrar', 'pagada', 'anulada']);
            $table->timestamp('inicio_tiempo')->nullable();
            $table->unsignedInteger('tarifa_cronometro')->nullable();
            $table->foreignId('mesa_cronometro_id')->nullable()->constrained('mesas');
            $table->enum('division', ['igual', 'items'])->nullable();
            $table->unsignedInteger('partes')->nullable();
            $table->timestamps();
        });
        DB::statement("CREATE UNIQUE INDEX cuenta_activa_por_mesa ON cuentas (mesa_id) WHERE estado IN ('abierta', 'por_cobrar')");

        Schema::create('detalle_cuentas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas')->index();
            $table->enum('tipo_item', ['partida', 'producto', 'tiempo']);
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('mesa_id')->constrained('mesas');
            $table->string('descripcion');
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('precio_unitario');
            $table->unsignedInteger('costo_unitario')->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->foreignId('user_id')->constrained();
            $table->timestamp('anulado_en')->nullable();
            $table->timestamps();
        });

        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura')->unique();
            $table->foreignId('cuenta_id')->unique()->constrained('cuentas');
            $table->string('mesa_nombre');
            foreach (['subtotal', 'descuento', 'total', 'monto_efectivo', 'monto_transferencia', 'monto_recibido', 'cambio'] as $campo) {
                $table->unsignedBigInteger($campo)->default(0);
            }
            $table->string('metodo_pago');
            $table->foreignId('user_id')->constrained();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->uuid('operacion')->unique();
            $table->foreignId('cuenta_id')->constrained('cuentas')->index();
            $table->foreignId('turno_id')->constrained('turnos')->index();
            $table->foreignId('user_id')->constrained();
            $table->json('medios');
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('monto_recibido');
            $table->unsignedBigInteger('cambio');
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('detalle_pago', function (Blueprint $table) {
            $table->foreignId('detalle_cuenta_id')->unique()->constrained('detalle_cuentas');
            $table->foreignId('pago_id')->constrained('pagos');
        });

        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->index();
            $table->foreignId('user_id')->constrained();
            $table->enum('tipo', ['entrada', 'venta', 'ajuste', 'merma']);
            $table->integer('cantidad');
            $table->unsignedInteger('costo_unitario');
            $table->unsignedInteger('saldo');
            $table->string('proveedor')->nullable();
            $table->string('motivo');
            $table->timestamps();
        });

        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->string('concepto');
            $table->string('categoria');
            $table->unsignedBigInteger('monto');
            $table->string('metodo_pago');
            $table->foreignId('user_id')->constrained();
            $table->foreignId('turno_id')->nullable()->constrained('turnos');
            $table->date('fecha')->index();
            $table->timestamps();
        });

        Schema::create('auditoria_anulaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_id')->constrained('cuentas');
            $table->foreignId('detalle_cuenta_id')->constrained('detalle_cuentas');
            $table->string('detalle_descripcion');
            $table->unsignedBigInteger('monto');
            $table->foreignId('user_id')->constrained();
            $table->string('motivo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['auditoria_anulaciones', 'gastos', 'movimientos_inventario', 'detalle_pago', 'pagos', 'facturas', 'detalle_cuentas', 'cuentas', 'turnos', 'productos', 'mesas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'activo']));
    }
};
