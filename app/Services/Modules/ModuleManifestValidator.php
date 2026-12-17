<?php

namespace App\Services\Modules;

use App\Models\PlatformModule;
use RuntimeException;

class ModuleManifestValidator
{
    /**
     * Validate declarative metadata only. This class never loads or executes a provider.
     *
     * @return array{api_version: string, permissions: array<int, string>, dependencies: array<int, string>}
     */
    public function validate(PlatformModule $module): array
    {
        $manifest = $module->manifest ?? [];
        $expectedApiVersion = (string) config('gameply.module_api_version', '1.0');
        $apiVersion = $manifest['api_version'] ?? $expectedApiVersion;

        if (! is_string($apiVersion) || $apiVersion !== $expectedApiVersion) {
            throw new RuntimeException('The module requires an unsupported Gameply module API version.');
        }

        $provider = $module->provider_class;

        if ($provider !== null && preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $provider) !== 1) {
            throw new RuntimeException('The module provider class name is invalid.');
        }

        $permissions = $manifest['permissions'] ?? [];

        if (! is_array($permissions)) {
            throw new RuntimeException('The module permissions manifest must be an array.');
        }

        foreach ($permissions as $permission) {
            if (! is_string($permission) || preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', $permission) !== 1) {
                throw new RuntimeException('The module contains an invalid permission identifier.');
            }
        }

        $dependencies = $manifest['dependencies'] ?? [];

        if (! is_array($dependencies)) {
            throw new RuntimeException('The module dependencies manifest must be an array.');
        }

        foreach ($dependencies as $dependency) {
            if (! is_string($dependency) || preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', $dependency) !== 1) {
                throw new RuntimeException('The module contains an invalid dependency identifier.');
            }

            $available = PlatformModule::query()
                ->where('module_id', $dependency)
                ->whereIn('status', ['validated', 'installed', 'enabled', 'disabled'])
                ->exists();

            if (! $available) {
                throw new RuntimeException('A declared module dependency is not installed: '.$dependency);
            }
        }

        return [
            'api_version' => $apiVersion,
            'permissions' => array_values($permissions),
            'dependencies' => array_values($dependencies),
        ];
    }
}
