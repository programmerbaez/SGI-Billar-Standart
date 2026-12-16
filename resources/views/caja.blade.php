<x-layout titulo="Caja">
    @php($cop = \App\OperacionCaja::cop(...))
    @php($medios = \App\OperacionCaja::MEDIOS)
    <header class="page-head"><div><p class="eyebrow">Operación diaria</p><h1>Caja y turnos</h1></div></header>
    <section class="panel section mb-5">
        @if($turno)
            <p class="eyebrow">Turno activo</p><h2>Turno #{{ $turno->id }} · Arqueo</h2>
            <p class="muted">Abierto el {{ $turno->created_at->format('d/m/Y H:i') }} · Base {{ $cop($turno->base_efectivo) }}</p>
            <form method="post" action="{{ route('caja.cerrar', $turno) }}" class="grid gap-4" x-data="arqueo(@js($esperado))" onsubmit="return window.confirm('¿Confirmas el cierre del turno? Revisa los importes reales antes de continuar.');">
                @csrf <input type="hidden" name="revision" value="{{ hash('sha256', json_encode($esperado)) }}">
                <div class="table-wrap"><table><thead><tr><th>Medio</th><th>Ventas</th><th>Esperado</th><th>Real</th><th>Diferencia</th></tr></thead><tbody>
                    @foreach($medios as $medio => $texto)
                        <tr>
                            <th scope="row">{{ $texto }}</th><td>{{ $cop($ventas[$medio]) }}</td><td>{{ $cop($esperado[$medio]) }}</td>
                            <td><input aria-label="Importe real en {{ $texto }}" name="real[{{ $medio }}]" type="number" @if($medio === 'efectivo') min="0" @endif x-model.number="real.{{ $medio }}" required></td>
                            <td x-text="cop(real.{{ $medio }} - ({{ $esperado[$medio] }}))">{{ $cop(0) }}</td>
                        </tr>
                    @endforeach
                </tbody></table></div>
                <p class="muted">El importe esperado incluye la base de efectivo y descuenta los gastos registrados en este turno.</p>
                <button class="button primary justify-self-start">Cerrar turno</button>
            </form>
        @else
            <p class="eyebrow">Sin turno activo</p><h2>Abrir caja</h2>
            <p class="muted">Define el efectivo inicial para empezar a registrar las operaciones del turno.</p>
            <form method="post" action="{{ route('caja.abrir') }}" class="cash-opening-form">
                @csrf <label>Base de efectivo <small class="muted">COP</small><input name="base_efectivo" type="number" min="0" value="0" required inputmode="numeric"></label>
                <button class="button primary">Abrir turno</button>
            </form>
        @endif
    </section>
    <section class="panel section">
        <div><p class="eyebrow">Consulta</p><h2>Historial de turnos</h2></div>
        @forelse($historial as $cierre)
            <details class="admin-row">
                <summary>Turno #{{ $cierre->id }} · {{ $cierre->created_at->format('d/m/Y H:i') }} a {{ $cierre->fecha_cierre->format('d/m/Y H:i') }}</summary>
                <div class="table-wrap"><table><thead><tr><th>Medio</th><th>Esperado</th><th>Real</th><th>Diferencia</th></tr></thead><tbody>
                    @foreach($medios as $medio => $texto)
                        <tr><th scope="row">{{ $texto }}</th><td>{{ $cop($cierre->esperado[$medio]) }}</td><td>{{ $cop($cierre->real[$medio]) }}</td><td>{{ $cop($cierre->real[$medio] - $cierre->esperado[$medio]) }}</td></tr>
                    @endforeach
                </tbody></table></div>
            </details>
        @empty
            <p class="empty">Aún no hay turnos cerrados.</p>
        @endforelse
        {{ $historial->links() }}
    </section>
</x-layout>
