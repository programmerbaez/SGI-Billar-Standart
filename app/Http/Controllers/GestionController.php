<?php

namespace App\Http\Controllers;

use App\Models\Anulacion;
use App\Models\Mesa;
use App\Models\User;
use App\OperacionCaja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class GestionController extends Controller
{
    public function index(Request $request): View
    {
        $datos = $request->validate([
            'tab' => ['nullable', Rule::in(['mesas', 'planos', 'usuarios', 'auditoria'])],
            'desde' => 'nullable|date_format:Y-m-d',
            'hasta' => 'nullable|date_format:Y-m-d|after_or_equal:desde',
            'busqueda' => 'nullable|string|max:120',
        ]);
        $anulaciones = Anulacion::with('usuario')
            ->when(! empty($datos['desde']), fn ($query) => $query->whereDate('created_at', '>=', $datos['desde']))
            ->when(! empty($datos['hasta']), fn ($query) => $query->whereDate('created_at', '<=', $datos['hasta']))
            ->when(! empty($datos['busqueda']), fn ($query) => $query->where('motivo', 'like', '%'.$datos['busqueda'].'%'))
            ->latest('id')->paginate(20)->withQueryString();

        return view('gestion', [
            'tab' => $datos['tab'] ?? 'mesas',
            'mesas' => Mesa::orderBy('id')->get(),
            'usuarios' => User::orderBy('name')->get(),
            'anulaciones' => $anulaciones,
        ]);
    }

    public function crearMesa(Request $request): RedirectResponse
    {
        $datos = $request->validate($this->reglasMesa());
        Mesa::create($this->modalidad($datos));

        return to_route('gestion')->with('aviso', 'Mesa creada.');
    }

    public function editarMesa(Request $request, Mesa $mesa): RedirectResponse
    {
        $datos = $this->modalidad($request->validate($this->reglasMesa($mesa) + ['activa' => 'required|boolean']));
        DB::transaction(function () use ($mesa, $datos) {
            $mesa->refresh();
            OperacionCaja::exigir($mesa->estado === 'libre' || ($datos['activa'] && $datos['tipo'] === $mesa->tipo), 'Libera la mesa antes de desactivarla o cambiar su tipo.');
            $mesa->update($datos);
        });

        return to_route('gestion')->with('aviso', 'Mesa actualizada.');
    }

    public function crearUsuario(Request $request): RedirectResponse
    {
        User::create($request->validate($this->reglasUsuario()));

        return to_route('gestion')->with('aviso', 'Usuario creado.');
    }

    public function editarUsuario(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate($this->reglasUsuario($usuario) + ['activo' => 'required|boolean']);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        DB::transaction(function () use ($usuario, $datos, $request) {
            $usuario->refresh();
            OperacionCaja::exigir($request->user()->id !== $usuario->id || ($datos['activo'] && $datos['role'] === 'admin'), 'Tu cuenta debe conservar el acceso de administrador.');
            $usuario->update($datos);
            if (isset($datos['password']) || ! $datos['activo']) {
                $usuario->forceFill(['session_version' => (int) $usuario->session_version + 1, 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
                \App\Models\PasswordResetCode::where('user_id', $usuario->id)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
                }
            }
        });

        return to_route('gestion')->with('aviso', 'Usuario actualizado.');
    }

    private function reglasUsuario(?User $usuario = null): array
    {
        return [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($usuario?->id)],
            'role' => 'required|in:admin,mesero',
            'password' => [$usuario ? 'nullable' : 'required', 'string', 'max:72', Password::min(8)],
        ];
    }

    private function reglasMesa(?Mesa $mesa = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('mesas')->ignore($mesa?->id)],
            'tipo' => 'required|in:billar,consumo',
            'modalidad' => 'required_if:tipo,billar|nullable|in:Pool,Tres Bandas,Libre',
            'tarifa_partida' => 'required|integer|min:1|max:999999999',
            'tarifa_hora' => 'required|integer|min:0|max:999999999',
        ];
    }

    private function modalidad(array $datos): array
    {
        if ($datos['tipo'] === 'consumo') {
            $datos['modalidad'] = null;
        }
        OperacionCaja::exigir((int) $datos['tarifa_hora'] === 0 || $datos['tarifa_hora'] >= 60, 'La tarifa por hora debe ser cero o al menos $ 60 COP.');

        return $datos;
    }
}
