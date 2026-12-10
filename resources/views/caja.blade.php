<x-layout titulo="Caja">
    @php($cop = \App\OperacionCaja::cop(...))
    @php($medios = \App\OperacionCaja::MEDIOS)
    <header class="page-head"><div><h1>Caja y turnos</h1></div></header>
    <section class="panel section mb-5">
        @if($turno)
            <h2>Turno #{{ $turno->id }} · Arqueo</h2>
            <p class="muted">Abierto el {{ $turno->created_at->format('d/m/Y H:i') }} · Base {{ $cop($turno->base_efectivo) }}</p>
            <form method="post" action="{{ route('caja.cerrar', $turno) }}" class="grid gap-4" x-data="arqueo(@js($esperado))">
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
            <h2>Abrir turno</h2>
            <form method="post" action="{{ route('caja.abrir') }}" class="inline-form">
                @csrf <label>Base de efectivo (COP)<input name="base_efectivo" type="number" min="0" value="0" required></label>
                <button class="button primary">Abrir caja</button>
            </form>
        @endif
    </section>
    <section class="panel section">
        <h2>Turnos cerrados</h2>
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
