<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlatformModule;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_a_module_without_executing_its_provider(): void
    {
        $module = app(ModuleRegistry::class)->register([
            'id' => 'gameply.sample-game',
            'name' => 'Sample Game',
            'version' => '1.0.0',
            'type' => 'game',
            'provider' => 'Vendor\\SampleGame\\SampleGameServiceProvider',
            'manifest' => ['api' => '1'],
        ]);

        $this->assertDatabaseHas('platform_modules', [
            'module_id' => 'gameply.sample-game',
            'status' => 'discovered',
            'module_type' => 'game',
        ]);
        $this->assertSame('discovered', $module->status);
        $this->assertSame(1, PlatformModule::query()->count());
        $this->assertDatabaseHas('audit_events', ['event' => 'module.registered']);
    }

    public function test_module_lifecycle_transitions_are_enforced(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.tournament',
            'name' => 'Tournament',
            'version' => '1.0.0',
            'type' => 'addon',
        ]);

        $this->assertSame('validated', $registry->validate('gameply.tournament')->status);
        $this->assertSame('installed', $registry->install('gameply.tournament')->status);
        $this->assertSame('enabled', $registry->enable('gameply.tournament')->status);
        $this->assertSame('disabled', $registry->disable('gameply.tournament')->status);
    }

    public function test_it_rejects_enabling_a_module_before_installation(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.not-installed',
            'name' => 'Not Installed',
            'version' => '1.0.0',
            'type' => 'game',
        ]);

        $this->expectException(RuntimeException::class);
        $registry->enable('gameply.not-installed');
    }

    public function test_it_rejects_invalid_module_identifiers(): void
    {
        $this->expectException(ValidationException::class);

        app(ModuleRegistry::class)->register([
            'id' => '../unsafe',
            'name' => 'Unsafe',
            'version' => '1.0.0',
            'type' => 'game',
        ]);
    }

    public function test_enabled_module_metadata_cannot_be_changed_until_disabled(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.locked-module',
            'name' => 'Locked Module',
            'version' => '1.0.0',
            'type' => 'addon',
        ]);
        $registry->validate('gameply.locked-module');
        $registry->install('gameply.locked-module');
        $registry->enable('gameply.locked-module');

        $this->expectException(RuntimeException::class);
        $registry->register([
            'id' => 'gameply.locked-module',
            'name' => 'Locked Module',
            'version' => '2.0.0',
            'type' => 'addon',
        ]);
    }

    public function test_install_requires_successful_manifest_validation(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.unvalidated',
            'name' => 'Unvalidated Module',
            'version' => '1.0.0',
            'type' => 'addon',
        ]);

        $this->expectException(RuntimeException::class);
        $registry->install('gameply.unvalidated');
    }

    public function test_manifest_validation_rejects_an_incompatible_platform_api_version(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.incompatible',
            'name' => 'Incompatible Module',
            'version' => '1.0.0',
            'type' => 'addon',
            'manifest' => ['api_version' => '99.0'],
        ]);

        $this->expectException(RuntimeException::class);
        $registry->validate('gameply.incompatible');
    }

    public function test_manifest_validation_rejects_missing_dependencies(): void
    {
        $registry = app(ModuleRegistry::class);
        $registry->register([
            'id' => 'gameply.dependent',
            'name' => 'Dependent Module',
            'version' => '1.0.0',
            'type' => 'addon',
            'manifest' => ['dependencies' => ['gameply.missing']],
        ]);

        $this->expectException(RuntimeException::class);
        $registry->validate('gameply.dependent');
    }
}
