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
    public function index(): View
    {
        return view('gestion', [
            'mesas' => Mesa::orderBy('id')->get(),
            'usuarios' => User::orderBy('name')->get(),
            'anulaciones' => Anulacion::with('usuario')->latest('id')->paginate(20),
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
                DB::table('sessions')->where('user_id', $usuario->id)->delete();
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
