<?php

namespace App\Services\Modules;

use App\Models\PlatformModule;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ModuleRegistry
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ModuleManifestValidator $manifestValidator,
    ) {}

    /**
     * Register trusted module metadata. This does not execute module code.
     *
     * @throws ValidationException
     */
    public function register(array $manifest): PlatformModule
    {
        $validated = Validator::make($manifest, [
            'id' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/'],
            'name' => ['required', 'string', 'max:160'],
            'version' => ['required', 'string', 'max:40', 'regex:/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?$/'],
            'type' => ['required', 'in:game,addon,core-extension'],
            'provider' => ['nullable', 'string', 'max:255'],
            'manifest' => ['nullable', 'array'],
        ])->validate();

        return DB::transaction(function () use ($validated): PlatformModule {
            $existing = PlatformModule::query()
                ->where('module_id', $validated['id'])
                ->lockForUpdate()
                ->first();

            $metadataChanged = $existing !== null && (
                $existing->name !== $validated['name']
                || $existing->version !== $validated['version']
                || $existing->module_type !== $validated['type']
                || $existing->provider_class !== ($validated['provider'] ?? null)
                || $existing->manifest !== ($validated['manifest'] ?? [])
            );

            if ($metadataChanged && ! in_array($existing->status, ['discovered', 'disabled'], true)) {
                throw new RuntimeException('Disable a module before changing its registered metadata.');
            }

            $values = [
                'name' => $validated['name'],
                'version' => $validated['version'],
                'module_type' => $validated['type'],
                'provider_class' => $validated['provider'] ?? null,
                'manifest' => $validated['manifest'] ?? [],
            ];

            if ($metadataChanged && $existing?->status === 'disabled') {
                $values['status'] = 'discovered';
                $values['validated_at'] = null;
                $values['validation_report'] = null;
                $values['installed_at'] = null;
                $values['enabled_at'] = null;
            }

            $module = PlatformModule::query()->updateOrCreate(
                ['module_id' => $validated['id']],
                $values,
            )->refresh();

            $this->auditLogger->record('module.registered', PlatformModule::class, $module->id, [
                'module_id' => $module->module_id,
                'version' => $module->version,
            ]);

            return $module;
        });
    }

    public function validate(string $moduleId): PlatformModule
    {
        return DB::transaction(function () use ($moduleId): PlatformModule {
            $module = $this->lockedModule($moduleId);

            if ($module->status !== 'discovered') {
                throw new RuntimeException('Only discovered modules can be validated.');
            }

            $report = $this->manifestValidator->validate($module);

            $module->forceFill([
                'status' => 'validated',
                'validated_at' => now(),
                'validation_report' => $report,
            ])->save();

            $module->refresh();
            $this->auditLogger->record('module.validated', PlatformModule::class, $module->id, [
                'module_id' => $module->module_id,
                'api_version' => $report['api_version'],
            ]);

            return $module;
        });
    }

    public function install(string $moduleId): PlatformModule
    {
        return DB::transaction(function () use ($moduleId): PlatformModule {
            $module = $this->lockedModule($moduleId);

            if ($module->status !== 'validated' || $module->validated_at === null) {
                throw new RuntimeException('Only discovered or disabled modules can be installed.');
            }

            $module->forceFill([
                'status' => 'installed',
                'installed_at' => now(),
                'enabled_at' => null,
            ])->save();

            $module->refresh();
            $this->auditLogger->record('module.installed', PlatformModule::class, $module->id, ['module_id' => $module->module_id]);

            return $module;
        });
    }

    public function enable(string $moduleId): PlatformModule
    {
        return DB::transaction(function () use ($moduleId): PlatformModule {
            $module = $this->lockedModule($moduleId);

            if (in_array($module->status, ['installed', 'disabled'], true) === false || $module->installed_at === null) {
                throw new RuntimeException('Only installed modules can be enabled.');
            }

            $module->forceFill([
                'status' => 'enabled',
                'enabled_at' => now(),
            ])->save();

            $module->refresh();
            $this->auditLogger->record('module.enabled', PlatformModule::class, $module->id, ['module_id' => $module->module_id]);

            return $module;
        });
    }

    public function disable(string $moduleId): PlatformModule
    {
        return DB::transaction(function () use ($moduleId): PlatformModule {
            $module = $this->lockedModule($moduleId);

            if ($module->status !== 'enabled') {
                throw new RuntimeException('Only enabled modules can be disabled.');
            }

            $module->forceFill([
                'status' => 'disabled',
                'enabled_at' => null,
            ])->save();

            $module->refresh();
            $this->auditLogger->record('module.disabled', PlatformModule::class, $module->id, ['module_id' => $module->module_id]);

            return $module;
        });
    }

    private function lockedModule(string $moduleId): PlatformModule
    {
        return PlatformModule::query()
            ->where('module_id', $moduleId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
