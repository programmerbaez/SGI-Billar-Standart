<?php

namespace Tests\Feature;

use App\Models\ConfiguracionComercial;
use App\Models\Cuenta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConfiguracionComercialTest extends TestCase
{
    use RefreshDatabase;

    public function test_views_receive_defaults_and_admin_can_save_settings(): void
    {
        $this->get(route('portada'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee('SGI Billar');
        $this->assertSame('SGI Billar', ConfiguracionComercial::defaults()->nombre_comercial);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('establecimiento'))->assertOk();
        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar Central', 'tema_predeterminado' => 'dark', 'color_acento' => 'verde',
            'comprobante_direccion' => 'Calle 1',
        ])->assertRedirect();
        $this->assertDatabaseHas('configuraciones_comerciales', ['id' => 1, 'nombre_comercial' => 'Billar Central']);
    }

    public function test_mesero_is_forbidden_and_invalid_options_are_rejected(): void
    {
        $server = User::factory()->create(['role' => 'mesero']);
        $this->actingAs($server)->get(route('establecimiento'))->assertForbidden();
        $this->actingAs($server)->put(route('establecimiento.actualizar'), [])->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'X', 'tema_predeterminado' => 'neon', 'color_acento' => 'naranja',
        ])->assertSessionHasErrors(['tema_predeterminado', 'color_acento']);
    }

    public function test_logo_upload_and_removal_use_public_storage(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar', 'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertRedirect();
        $path = ConfiguracionComercial::find(1)->logo_path;
        $this->assertStringStartsWith('branding/', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar', 'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
            'eliminar_logo' => '1',
        ])->assertRedirect();
        $this->assertNull(ConfiguracionComercial::find(1)->logo_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_svg_logo_is_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar', 'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
            'logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_public_and_receipt_views_show_configured_name_and_receipt_metadata(): void
    {
        ConfiguracionComercial::create([
            'id' => 1, 'nombre_comercial' => 'Billar Central', 'tema_predeterminado' => 'dark',
            'color_acento' => 'verde', 'comprobante_direccion' => 'Calle 123',
            'comprobante_telefono' => '555-0100', 'comprobante_mensaje' => 'Gracias por su visita',
        ]);
        $this->get(route('portada'))->assertOk()->assertSee('Billar Central')->assertSee('data-theme-default="dark"', false);
        $cuenta = Cuenta::factory()->create(['estado' => 'por_cobrar']);
        $this->actingAs(User::factory()->create(['role' => 'mesero']))->get(route('cuentas.tirilla', $cuenta))
            ->assertOk()->assertSee('Billar Central')->assertSee('Calle 123')
            ->assertSee('555-0100')->assertSee('Gracias por su visita');
    }

    public function test_public_view_uses_defaults_when_settings_row_is_missing(): void
    {
        $this->get(route('portada'))->assertOk()->assertSee('SGI Billar')->assertSee('data-theme-default="auto"', false);
    }

    public function test_views_fall_back_safely_when_settings_migration_is_missing(): void
    {
        Schema::dropIfExists('configuraciones_comerciales');

        $this->get(route('portada'))->assertOk()->assertSee('SGI Billar');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('establecimiento'))->assertOk()->assertSee('SGI Billar');
        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar', 'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
        ])->assertSessionHasErrors('establecimiento');
    }

    public function test_failed_logo_replacement_removes_new_upload_and_preserves_existing_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $oldPath = 'branding/existing.png';
        Storage::disk('public')->put($oldPath, 'old');
        ConfiguracionComercial::create([
            'id' => 1, 'nombre_comercial' => 'Billar', 'logo_path' => $oldPath,
            'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
        ]);
        ConfiguracionComercial::saving(function (): void {
            throw new \RuntimeException('Simulated database failure');
        });

        $this->actingAs($admin)->put(route('establecimiento.actualizar'), [
            'nombre_comercial' => 'Billar', 'tema_predeterminado' => 'auto', 'color_acento' => 'azul',
            'logo' => UploadedFile::fake()->image('replacement.png'),
        ])->assertServerError();

        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame($oldPath, ConfiguracionComercial::find(1)->logo_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('branding'));
    }
}
