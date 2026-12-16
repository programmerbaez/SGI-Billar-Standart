<?php

namespace App\Http\Controllers;

use App\Models\ElementoPlano;
use App\Models\Mesa;
use App\Models\Plano;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanoController extends Controller
{
    public function editor(?Plano $plano = null): View
    {
        $plan = $plano ?? Plano::orderByDesc('active')->firstOrFail();

        $initial = [
            'plan' => $plan->only(['id', 'name', 'width', 'height', 'version', 'active']),
            'zones' => $plan->zonas->map(fn ($zone) => $zone->only(['id', 'name', 'x', 'y', 'width', 'height', 'rotation', 'z_index', 'locked']) + ['client_key' => 'zone-'.$zone->id])->values(),
            'elements' => $plan->elementos()->with('mesa')->get()->map(fn ($element) => $this->elementData($element) + ['zone_key' => $element->zone_id ? 'zone-'.$element->zone_id : null])->values(),
            'plans' => Plano::orderBy('id')->get(['id', 'name']),
            'mesaPalette' => Mesa::orderBy('id')->get(['id', 'nombre', 'tipo', 'activa']),
        ];

        return view('planos.editor', compact('initial'));
    }

    public function operativo(): JsonResponse
    {
        $plan = Plano::where('active', true)->orderBy('id')->first();
        if (! $plan) {
            return response()->json(['data' => ['plan' => null, 'zones' => [], 'elements' => []]]);
        }

        return $this->show($plan);
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'width' => ['required', 'integer', 'min:1', 'max:10000'], 'height' => ['required', 'integer', 'min:1', 'max:10000']]);
        $plan = Plano::create($data + ['active' => false, 'version' => 1]);

        return redirect()->route('planos.editor', ['plano' => $plan->id]);
    }

    public function activate(Request $request, Plano $plano): JsonResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);

        return DB::transaction(function () use ($plano, $data): JsonResponse {
            $target = Plano::whereKey($plano->id)->lockForUpdate()->firstOrFail();
            if ($target->version !== (int) $data['version']) {
                return response()->json(['message' => 'El plano fue modificado.', 'version' => $target->version], 409);
            }
            $active = Plano::where('active', true)->lockForUpdate()->first();
            if ($active && $active->id !== $target->id) {
                $active->active = false;
                $active->version++;
                $active->save();
            }
            if (! $target->active) {
                $target->active = true;
                $target->version++;
                $target->save();
            }

            return response()->json(['data' => ['id' => $target->id, 'version' => $target->version]]);
        });
    }

    public function moveMesa(Request $request, Plano $plano): JsonResponse
    {
        $data = $request->validate([
            'mesa_id' => ['required', 'integer', 'exists:mesas,id'],
            'target_plan_id' => ['required', 'integer', 'exists:planos,id'],
            'source_version' => ['required', 'integer', 'min:1'],
            'target_version' => ['required', 'integer', 'min:1'],
        ]);

        if ((int) $data['target_plan_id'] === $plano->id) {
            throw ValidationException::withMessages(['target_plan_id' => 'El destino debe ser otro plano.']);
        }

        return DB::transaction(function () use ($data, $plano): JsonResponse {
            $source = Plano::whereKey($plano->id)->lockForUpdate()->firstOrFail();
            $target = Plano::whereKey($data['target_plan_id'])->lockForUpdate()->firstOrFail();
            if ($source->version !== (int) $data['source_version'] || $target->version !== (int) $data['target_version']) {
                return response()->json(['message' => 'Uno de los planos fue modificado.', 'source_version' => $source->version, 'target_version' => $target->version], 409);
            }
            $element = $source->elementos()->where('mesa_id', $data['mesa_id'])->firstOrFail();
            if ($target->elementos()->where('mesa_id', $data['mesa_id'])->exists()) {
                throw ValidationException::withMessages(['mesa_id' => 'La mesa ya está ubicada en el plano destino.']);
            }
            $element->update(['plan_id' => $target->id, 'zone_id' => null]);
            $source->increment('version');
            $target->increment('version');

            return response()->json(['data' => ['source_version' => $source->fresh()->version, 'target_version' => $target->fresh()->version]]);
        });
    }

    public function show(Plano $plano): JsonResponse
    {
        return response()->json(['data' => [
            'plan' => $plano->only(['id', 'name', 'width', 'height', 'version', 'active']),
            'zones' => $plano->zonas()->get()->map(fn ($zone) => $zone->only(['id', 'name', 'x', 'y', 'width', 'height', 'rotation', 'z_index', 'locked'])),
            'elements' => $plano->elementos()->with('mesa')->get()->map(fn ($element) => $this->elementData($element)),
        ]]);
    }

    public function update(Request $request, Plano $plano): JsonResponse
    {
        return $this->saveSnapshot($request, $plano);
    }

    private function saveSnapshot(Request $request, Plano $plano): JsonResponse
    {
        $data = $request->all();
        $data['zones'] ??= [];
        $data['elements'] ??= [];
        $data = validator($data, [
            'version' => ['required', 'integer', 'min:1'],
            'plan' => ['required', 'array'],
            'plan.name' => ['required', 'string', 'max:255'],
            'plan.width' => ['required', 'integer', 'min:1', 'max:10000'],
            'plan.height' => ['required', 'integer', 'min:1', 'max:10000'],
            'plan.active' => ['required', 'boolean'],
            'zones' => ['present', 'array'],
            'zones.*.id' => ['nullable', 'integer'],
            'zones.*.client_key' => ['nullable', 'string', 'max:80'],
            'zones.*.name' => ['required', 'string', 'max:255'],
            'zones.*.x' => ['required', 'integer', 'min:0'],
            'zones.*.y' => ['required', 'integer', 'min:0'],
            'zones.*.width' => ['required', 'integer', 'min:1'],
            'zones.*.height' => ['required', 'integer', 'min:1'],
            'zones.*.rotation' => ['required', 'integer', 'between:0,359'],
            'zones.*.z_index' => ['required', 'integer', 'min:0'],
            'zones.*.locked' => ['required', 'boolean'],
            'elements' => ['present', 'array'],
            'elements.*.id' => ['nullable', 'integer'],
            'elements.*.zone_id' => ['nullable', 'integer'],
            'elements.*.zone_key' => ['nullable', 'string', 'max:80'],
            'elements.*.mesa_id' => ['nullable', 'integer', 'exists:mesas,id'],
            'elements.*.type' => ['required', 'in:mesa,decor'],
            'elements.*.label' => ['nullable', 'string', 'max:255'],
            'elements.*.x' => ['required', 'integer', 'min:0'],
            'elements.*.y' => ['required', 'integer', 'min:0'],
            'elements.*.width' => ['required', 'integer', 'min:1'],
            'elements.*.height' => ['required', 'integer', 'min:1'],
            'elements.*.rotation' => ['required', 'integer', 'between:0,359'],
            'elements.*.z_index' => ['required', 'integer', 'min:0'],
            'elements.*.locked' => ['required', 'boolean'],
            'elements.*.color' => ['nullable', 'in:#64748b,#94a3b8,#f59e0b,#ef4444,#22c55e,#3b82f6'],
        ])->validate();
        $zoneKeys = [];
        foreach ($data['zones'] as $zone) {
            if (isset($zone['client_key'])) {
                if (isset($zoneKeys[$zone['client_key']])) {
                    throw ValidationException::withMessages(['zones' => 'Las claves temporales deben ser únicas.']);
                }
                $zoneKeys[$zone['client_key']] = true;
            }
        }
        $zoneIdsInSnapshot = array_filter(array_column($data['zones'], 'id'));
        if (count($zoneIdsInSnapshot) !== count(array_unique($zoneIdsInSnapshot))) {
            throw ValidationException::withMessages(['zones' => 'No se puede repetir una zona.']);
        }
        $elementIdsInSnapshot = array_filter(array_column($data['elements'], 'id'));
        if (count($elementIdsInSnapshot) !== count(array_unique($elementIdsInSnapshot))) {
            throw ValidationException::withMessages(['elements' => 'No se puede repetir un elemento.']);
        }
        foreach ($data['zones'] as $zone) {
            if (isset($zone['id']) && ! $plano->zonas()->whereKey($zone['id'])->exists()) {
                throw ValidationException::withMessages(['zones' => 'Una zona no pertenece a este plano.']);
            }
            if ($data['plan']['width'] < $zone['x'] + $zone['width'] || $data['plan']['height'] < $zone['y'] + $zone['height']) {
                throw ValidationException::withMessages(['zones' => 'Las zonas deben estar dentro del plano.']);
            }
        }
        foreach ($data['elements'] as $element) {
            if (isset($element['id']) && ! $plano->elementos()->whereKey($element['id'])->exists()) {
                throw ValidationException::withMessages(['elements' => 'Un elemento no pertenece a este plano.']);
            }
            if ($data['plan']['width'] < $element['x'] + $element['width'] || $data['plan']['height'] < $element['y'] + $element['height']) {
                throw ValidationException::withMessages(['elements' => 'Los elementos deben estar dentro del plano.']);
            }
            if (($element['type'] === 'mesa') !== isset($element['mesa_id'])) {
                throw ValidationException::withMessages(['elements' => 'Una mesa requiere mesa_id y decoración no admite mesa_id.']);
            }
            if (isset($element['zone_id']) && ! collect($data['zones'])->contains(fn ($zone) => isset($zone['id']) && (int) $zone['id'] === (int) $element['zone_id'])) {
                throw ValidationException::withMessages(['elements' => 'La zona referenciada no pertenece a la instantánea.']);
            }
            if (isset($element['zone_key']) && ! collect($data['zones'])->contains(fn ($zone) => ($zone['client_key'] ?? null) === $element['zone_key'])) {
                throw ValidationException::withMessages(['elements' => 'La zona temporal referenciada no existe.']);
            }
            if (isset($element['zone_id']) && ! $plano->zonas()->whereKey($element['zone_id'])->exists()) {
                throw ValidationException::withMessages(['elements' => 'La zona referenciada no pertenece a este plano.']);
            }
            if (isset($element['zone_id']) && ! in_array((int) $element['zone_id'], array_map('intval', $zoneIdsInSnapshot), true)) {
                throw ValidationException::withMessages(['elements' => 'La zona referenciada debe estar en la instantánea.']);
            }
        }
        if (count(array_filter(array_column($data['elements'], 'mesa_id'))) !== count(array_unique(array_filter(array_column($data['elements'], 'mesa_id'))))) {
            throw ValidationException::withMessages(['elements' => 'Una mesa solo puede aparecer una vez por plano.']);
        }

        return DB::transaction(function () use ($data, $plano): JsonResponse {
            $lockedPlan = Plano::whereKey($plano->id)->lockForUpdate()->firstOrFail();
            if ($lockedPlan->version !== (int) $data['version']) {
                return response()->json(['message' => 'El plano fue modificado por otro usuario.', 'version' => $lockedPlan->version], 409);
            }
            $newActive = (bool) $data['plan']['active'];
            if ($newActive && ! $lockedPlan->active) {
                Plano::where('active', true)->whereKeyNot($lockedPlan->id)
                    ->update(['active' => false, 'version' => DB::raw('version + 1')]);
            }
            $lockedPlan->fill($data['plan']);
            $lockedPlan->version++;
            $lockedPlan->save();
            $zoneIds = [];
            $zoneMap = [];
            foreach ($data['zones'] as $zone) {
                $id = $zone['id'] ?? null;
                $key = $zone['client_key'] ?? null;
                unset($zone['id'], $zone['client_key']);
                $record = is_numeric($id) ? $lockedPlan->zonas()->whereKey($id)->firstOrFail() : $lockedPlan->zonas()->make();
                $record->fill($zone);
                $record->save();
                $zoneIds[] = $record->id;
                if ($id !== null) {
                    $zoneMap[(string) $id] = $record->id;
                }
                if ($key !== null) {
                    $zoneMap[$key] = $record->id;
                }
            }
            $elementIds = [];
            foreach ($data['elements'] as $element) {
                $id = $element['id'] ?? null;
                unset($element['id']);
                if (isset($element['zone_key'])) {
                    $element['zone_id'] = $zoneMap[$element['zone_key']];
                }
                unset($element['zone_key']);
                $record = is_numeric($id) ? $lockedPlan->elementos()->whereKey($id)->firstOrFail() : $lockedPlan->elementos()->make();
                $record->fill($element);
                if ($record->type === 'mesa') {
                    $record->label = Mesa::findOrFail($record->mesa_id)->nombre;
                }
                $record->save();
                $elementIds[] = $record->id;
            }
            $lockedPlan->elementos()->whereNotIn('id', $elementIds ?: [0])->delete();
            $lockedPlan->zonas()->whereNotIn('id', $zoneIds ?: [0])->delete();

            return response()->json(['data' => ['version' => $lockedPlan->version]]);
        });
    }

    private function planData(Plano $plan): array
    {
        return $plan->only(['id', 'name', 'width', 'height', 'version', 'active']);
    }

    private function elementData(ElementoPlano $element): array
    {
        return array_merge($element->only(['id', 'zone_id', 'mesa_id', 'label', 'x', 'y', 'width', 'height', 'rotation', 'z_index', 'locked', 'color']), [
            'name' => $element->label,
            'kind' => $element->type === 'mesa' ? 'table' : 'decor',
            'type' => $element->type,
            'layer' => $element->z_index,
            'mesa' => $element->mesa?->only(['id', 'nombre', 'tipo', 'activa', 'estado']),
        ]);
    }
}
