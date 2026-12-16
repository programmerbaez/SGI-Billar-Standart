<?php

namespace Tests\Feature;

use App\Models\Cuenta;
use App\Models\ElementoPlano;
use App\Models\Mesa;
use App\Models\Plano;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlanoEditorTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Plano::query()->update(['active' => false]);
    }

    public function test_admin_can_render_editor_with_existing_mesas_and_apostrophes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create(['nombre' => "Pool O'Connor"]);
        $plan = Plano::create(['name' => "Salón O'Connor", 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $plan->elementos()->create(['mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => $mesa->nombre, 'x' => 10, 'y' => 10, 'width' => 100, 'height' => 80]);

        $this->actingAs($admin)->get(route('planos.editor', $plan))
            ->assertOk()->assertSee('Editor de planos')->assertSee('data-initial', false)
            ->assertViewHas('initial', fn (array $initial) => $initial['elements']->contains(fn (array $element) => $element['mesa_id'] === $mesa->id));
    }

    public function test_admin_can_read_save_versioned_snapshot_and_visual_removal_preserves_mesa_and_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create();
        $cuenta = Cuenta::factory()->create(['mesa_id' => $mesa->id]);
        $plan = Plano::create(['name' => 'Principal', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $element = ElementoPlano::create(['plan_id' => $plan->id, 'mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => $mesa->nombre, 'x' => 5, 'y' => 5, 'width' => 100, 'height' => 80]);
        $payload = ['version' => 1, 'plan' => ['name' => 'Renovado', 'width' => 800, 'height' => 600, 'active' => true], 'zones' => [], 'elements' => []];

        $this->actingAs($admin)->get(route('planos.show', $plan))->assertOk()->assertJsonPath('data.elements.0.mesa_id', $mesa->id);
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $payload)->assertOk()->assertJsonPath('data.version', 2);
        $this->assertDatabaseMissing('elementos_plano', ['id' => $element->id]);
        $this->assertDatabaseHas('mesas', ['id' => $mesa->id]);
        $this->assertDatabaseHas('cuentas', ['id' => $cuenta->id]);
    }

    public function test_mesero_cannot_access_editor_or_mutation_and_stale_snapshot_is_conflict(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $server = User::factory()->create(['role' => 'mesero']);
        $plan = Plano::create(['name' => 'Principal', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $payload = ['version' => 1, 'plan' => ['name' => 'Editado', 'width' => 800, 'height' => 600, 'active' => true], 'zones' => [], 'elements' => []];
        $this->actingAs($server)->get(route('planos.editor'))->assertForbidden();
        $this->actingAs($server)->put(route('planos.update', $plan), $payload)->assertForbidden();
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $payload)->assertOk();
        $payload['plan']['name'] = 'No debe guardarse';
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $payload)->assertStatus(409)->assertJsonPath('version', 2);
        $this->assertSame('Editado', $plan->fresh()->name);
    }

    public function test_tablero_plan_selector_is_admin_only_and_includes_assigned_mesas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $server = User::factory()->create(['role' => 'mesero']);
        $mesa = Mesa::factory()->create();
        $active = Plano::create(['name' => 'Principal', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $inactive = Plano::create(['name' => 'Archivo', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => false]);
        ElementoPlano::create(['plan_id' => $active->id, 'mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => $mesa->nombre, 'x' => 5, 'y' => 5, 'width' => 100, 'height' => 80]);
        ElementoPlano::create(['plan_id' => $inactive->id, 'mesa_id' => null, 'type' => 'mesa', 'label' => 'N/A', 'x' => 5, 'y' => 5, 'width' => 100, 'height' => 80]);

        $this->actingAs($admin)->get(route('tablero'))->assertOk()->assertViewHas('planos', function ($planos) use ($active, $inactive, $mesa): bool {
            return $planos->contains(fn ($plan) => $plan['id'] === $active->id
                    && $plan['name'] === 'Principal' && $plan['active'] === true
                    && $plan['mesa_ids'] === [$mesa->id])
                && $planos->contains(fn ($plan) => $plan['id'] === $inactive->id
                    && $plan['name'] === 'Archivo' && $plan['active'] === false
                    && $plan['mesa_ids'] === []);
        });
        $this->actingAs($server)->get(route('tablero'))->assertOk()->assertViewHas('planos', fn ($planos) => $planos->contains(fn ($plan) => $plan['id'] === $active->id && $plan['mesa_ids'] === [$mesa->id]));
    }

    public function test_operational_floor_includes_unassigned_live_mesas_without_changing_accounts(): void
    {
        $server = User::factory()->create(['role' => 'mesero']);
        $mesa = Mesa::factory()->create(['tipo' => 'consumo', 'modalidad' => null]);
        $cuenta = Cuenta::factory()->create(['mesa_id' => $mesa->id]);
        $plan = Plano::create(['name' => 'Principal', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $this->actingAs($server)->get(route('planos.operativo'))
            ->assertOk()->assertJsonPath('data.plan.id', $plan->id)->assertJsonPath('data.elements', []);
        $response = $this->actingAs($server)->get(route('tablero'))->assertOk();
        $this->assertTrue($response->viewData('planos')->contains(fn ($listedPlan) => $listedPlan['id'] === $plan->id && $listedPlan['mesa_ids'] === []));
        $this->assertDatabaseHas('mesas', ['id' => $mesa->id]);
        $this->assertDatabaseHas('cuentas', ['id' => $cuenta->id, 'mesa_id' => $mesa->id]);
    }

    public function test_created_zone_can_be_referenced_by_client_key_and_duplicate_mesa_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create();
        $plan = Plano::create(['name' => 'Principal', 'width' => 800, 'height' => 600, 'version' => 1, 'active' => true]);
        $payload = ['version' => 1, 'plan' => ['name' => 'Principal', 'width' => 800, 'height' => 600, 'active' => true], 'zones' => [['client_key' => 'z-a', 'name' => 'Sala', 'x' => 0, 'y' => 0, 'width' => 400, 'height' => 400, 'rotation' => 0, 'z_index' => 0, 'locked' => false]], 'elements' => [['zone_key' => 'z-a', 'mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => $mesa->nombre, 'x' => 10, 'y' => 10, 'width' => 100, 'height' => 80, 'rotation' => 0, 'z_index' => 0, 'locked' => false]]];
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $payload)->assertOk();
        $this->assertDatabaseHas('elementos_plano', ['plan_id' => $plan->id, 'mesa_id' => $mesa->id]);
    }

    public function test_snapshot_rejects_cross_plan_zone_and_duplicate_mesas_without_writes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create();
        $plan = Plano::create(['name' => 'A', 'width' => 500, 'height' => 500, 'version' => 1, 'active' => true]);
        $other = Plano::create(['name' => 'B', 'width' => 500, 'height' => 500, 'version' => 1, 'active' => false]);
        $zone = $other->zonas()->create(['name' => 'Privada', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 100]);
        $base = ['version' => 1, 'plan' => ['name' => 'A', 'width' => 500, 'height' => 500, 'active' => true], 'zones' => [], 'elements' => []];
        $base['elements'] = [['zone_id' => $zone->id, 'mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => 'Mesa', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 50, 'rotation' => 0, 'z_index' => 0, 'locked' => false]];
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $base)->assertUnprocessable();
        $base['elements'][0]['zone_id'] = null;
        $base['elements'][] = $base['elements'][0];
        $this->actingAs($admin)->putJson(route('planos.update', $plan), $base)->assertUnprocessable();
        $this->assertSame(1, $plan->fresh()->version);
        $this->assertDatabaseCount('elementos_plano', 0);
    }

    public function test_populated_mesa_table_migration_copies_all_tables_without_changing_operational_records(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('elementos_plano');
        Schema::dropIfExists('zonas');
        Schema::dropIfExists('planos');
        Schema::enableForeignKeyConstraints();
        $mesa = Mesa::factory()->create();
        $cuenta = Cuenta::factory()->create(['mesa_id' => $mesa->id]);
        $migration = require database_path('migrations/2026_12_16_000000_create_layout_tables.php');
        $migration->up();
        $plan = DB::table('planos')->first();
        $this->assertSame(1, DB::table('elementos_plano')->where('mesa_id', $mesa->id)->count());
        $this->assertSame($cuenta->id, DB::table('cuentas')->where('mesa_id', $mesa->id)->value('id'));
        $this->assertGreaterThanOrEqual(800, $plan->height);
        $migration->down();
        $this->assertDatabaseHas('mesas', ['id' => $mesa->id]);
        $this->assertDatabaseHas('cuentas', ['id' => $cuenta->id]);
    }

    public function test_snapshot_activation_keeps_one_active_plan_and_versions_both_atomically(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $active = Plano::create(['name' => 'Activa', 'width' => 500, 'height' => 500, 'version' => 1, 'active' => true]);
        $inactive = Plano::create(['name' => 'Inactiva', 'width' => 500, 'height' => 500, 'version' => 1, 'active' => false]);
        $payload = ['version' => 1, 'plan' => ['name' => 'Inactiva', 'width' => 500, 'height' => 500, 'active' => true], 'zones' => [], 'elements' => []];
        $this->actingAs($admin)->putJson(route('planos.update', $inactive), $payload)->assertOk();
        $this->assertSame(1, Plano::where('active', true)->count());
        $this->assertFalse((bool) $active->fresh()->active);
        $this->assertSame(2, $active->fresh()->version);
        $this->assertTrue((bool) $inactive->fresh()->active);
        $this->assertSame(2, $inactive->fresh()->version);
    }

    public function test_explicit_activation_requires_current_version_and_keeps_active_plan_on_conflict(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $active = Plano::create(['name' => 'Activa', 'width' => 500, 'height' => 500, 'version' => 1, 'active' => true]);
        $target = Plano::create(['name' => 'Destino', 'width' => 500, 'height' => 500, 'version' => 3, 'active' => false]);
        $this->actingAs($admin)->postJson(route('planos.activate', $target), ['version' => 2])
            ->assertStatus(409)->assertJsonPath('version', 3);
        $this->assertTrue((bool) $active->fresh()->active);
        $this->assertFalse((bool) $target->fresh()->active);
        $this->actingAs($admin)->postJson(route('planos.activate', $target), ['version' => 3])->assertOk();
        $this->assertSame(1, Plano::where('active', true)->count());
        $this->assertFalse((bool) $active->fresh()->active);
        $this->assertSame(2, $active->fresh()->version);
        $this->assertTrue((bool) $target->fresh()->active);
        $this->assertSame(4, $target->fresh()->version);
    }

    public function test_move_mesa_rejects_stale_versions_without_moving_element(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mesa = Mesa::factory()->create();
        $source = Plano::create(['name' => 'Origen', 'width' => 500, 'height' => 500, 'version' => 2, 'active' => true]);
        $target = Plano::create(['name' => 'Destino', 'width' => 500, 'height' => 500, 'version' => 4, 'active' => false]);
        $element = ElementoPlano::create(['plan_id' => $source->id, 'mesa_id' => $mesa->id, 'type' => 'mesa', 'label' => $mesa->nombre, 'x' => 1, 'y' => 1, 'width' => 50, 'height' => 50]);
        $this->actingAs($admin)->postJson(route('planos.move-mesa', $source), ['mesa_id' => $mesa->id, 'target_plan_id' => $target->id, 'source_version' => 1, 'target_version' => 4])->assertStatus(409);
        $this->assertSame($source->id, $element->fresh()->plan_id);
    }
}
