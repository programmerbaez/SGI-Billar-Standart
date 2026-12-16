<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionComercial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ConfiguracionComercialController extends Controller
{
    public function edit(): View
    {
        return view('establecimiento', ['establecimiento' => $this->settings()]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (! DB::getSchemaBuilder()->hasTable('configuraciones_comerciales')) {
            return back()->withErrors(['establecimiento' => 'Falta aplicar la migración de configuración comercial.']);
        }

        $data = Validator::make($request->all(), [
            'nombre_comercial' => ['required', 'string', 'max:120'],
            'tema_predeterminado' => ['required', 'in:auto,light,dark'],
            'color_acento' => ['required', 'in:azul,verde,borgona'],
            'comprobante_direccion' => ['nullable', 'string', 'max:255'],
            'comprobante_telefono' => ['nullable', 'string', 'max:40'],
            'comprobante_mensaje' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'eliminar_logo' => ['nullable', 'boolean'],
        ])->validate();

        $oldPath = ConfiguracionComercial::find(1)?->logo_path;
        $newPath = null;
        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('branding', 'public');
            if (! $newPath) {
                throw ValidationException::withMessages(['logo' => 'No se pudo guardar el logo.']);
            }
        }
        $data['logo_path'] = $newPath ?? (($data['eliminar_logo'] ?? false) ? null : $oldPath);
        unset($data['logo'], $data['eliminar_logo']);

        try {
            ConfiguracionComercial::updateOrCreate(['id' => 1], $data);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }

        if ($oldPath && $oldPath !== $data['logo_path'] && str_starts_with($oldPath, 'branding/')) {
            Storage::disk('public')->delete($oldPath);
        }

        return back()->with('status', 'La configuración se guardó correctamente.');
    }

    private function settings(): ConfiguracionComercial
    {
        try {
            return ConfiguracionComercial::find(1) ?? ConfiguracionComercial::defaults();
        } catch (Throwable) {
            return ConfiguracionComercial::defaults();
        }
    }
}
