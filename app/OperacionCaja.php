<?php

namespace App;

use App\Models\Cuenta;
use App\Models\Producto;
use App\Models\Turno;
use Illuminate\Validation\ValidationException;

class OperacionCaja
{
    public const MEDIOS = [
        'efectivo' => 'Efectivo', 'nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'transferencia' => 'Transferencia',
    ];

    public static function exigir(bool $condicion, string $mensaje): void
    {
        if (! $condicion) {
            throw ValidationException::withMessages(['operacion' => $mensaje]);
        }
    }

    public static function cop(int $monto): string
    {
        return '$ '.number_format($monto, 0, ',', '.').' COP';
    }

    public static function montoTiempo(Cuenta $cuenta): array
    {
        $segundos = max(0, now()->timestamp - $cuenta->inicio_tiempo->timestamp);
        $minutos = max(1, intdiv($segundos + 59, 60));

        return [$minutos, intdiv($minutos * $cuenta->tarifa_cronometro + 30, 60)];
    }

    public static function moverStock(Producto $producto, int $cantidad, string $tipo, int $usuario, string $motivo, ?string $proveedor = null): void
    {
        $saldo = $producto->stock_actual + $cantidad;
        self::exigir($saldo >= 0, 'El stock disponible es insuficiente.');
        $producto->update(['stock_actual' => $saldo]);
        $producto->movimientos()->create([
            'user_id' => $usuario, 'tipo' => $tipo, 'cantidad' => $cantidad, 'saldo' => $saldo,
            'costo_unitario' => $producto->precio_compra, 'motivo' => $motivo, 'proveedor' => $proveedor,
        ]);
    }

    public static function recaudo(iterable $pagos): array
    {
        $totales = array_fill_keys(array_keys(self::MEDIOS), 0);
        foreach ($pagos as $pago) {
            foreach ($pago->medios as $medio => $monto) {
                $totales[$medio] += $monto;
            }
        }

        return $totales;
    }

    public static function arqueo(Turno $turno): array
    {
        $totales = self::recaudo($turno->pagos()->cursor());
        $totales['efectivo'] += $turno->base_efectivo;
        foreach ($turno->gastos()->selectRaw('metodo_pago, SUM(monto) AS total')->groupBy('metodo_pago')->get() as $gasto) {
            $totales[$gasto->metodo_pago] -= $gasto->total;
        }

        return $totales;
    }
}
