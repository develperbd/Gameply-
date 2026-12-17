<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ModuleManagementRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_management_routes_require_the_module_permission(): void
    {
        $user = User::query()->create([
            'username' => 'module-viewer',
            'name' => 'Module Viewer',
            'email' => 'module-viewer@example.test',
            'password' => 'a-long-test-password',
        ]);

        $this->actingAs($user)->getJson(route('admin.modules.index'))->assertForbidden();
    }

    public function test_authorized_admin_can_register_validate_install_and_enable_a_module(): void
    {
        Gate::define('modules.manage', fn (User $user): bool => true);

        $user = User::query()->create([
            'username' => 'module-admin',
            'name' => 'Module Admin',
            'email' => 'module-admin@example.test',
            'password' => 'a-long-test-password',
        ]);

        $this->actingAs($user)->postJson(route('admin.modules.store'), [
            'id' => 'gameply.route-addon',
            'name' => 'Route Add-on',
            'version' => '1.0.0',
            'type' => 'addon',
            'manifest' => ['api_version' => '1.0'],
        ])->assertCreated()->assertJsonPath('data.status', 'discovered');

        $this->postJson(route('admin.modules.validate', 'gameply.route-addon'))
            ->assertOk()
            ->assertJsonPath('data.status', 'validated');

        $this->postJson(route('admin.modules.install', 'gameply.route-addon'))
            ->assertOk()
            ->assertJsonPath('data.status', 'installed');

        $this->postJson(route('admin.modules.enable', 'gameply.route-addon'))
            ->assertOk()
            ->assertJsonPath('data.status', 'enabled');
    }
}
