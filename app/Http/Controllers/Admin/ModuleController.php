<?php

namespace App\Http\Controllers\Admin;

use App\Models\PlatformModule;
use App\Services\Modules\ModuleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ModuleController
{
    public function index(): JsonResponse
    {
        Gate::authorize('modules.manage');

        return response()->json([
            'data' => PlatformModule::query()->orderBy('module_type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, ModuleRegistry $registry): JsonResponse
    {
        Gate::authorize('modules.manage');

        $module = $registry->register($request->validate([
            'id' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/'],
            'name' => ['required', 'string', 'max:160'],
            'version' => ['required', 'string', 'max:40', 'regex:/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?$/'],
            'type' => ['required', 'in:game,addon,core-extension'],
            'provider' => ['nullable', 'string', 'max:255'],
            'manifest' => ['nullable', 'array'],
        ]));

        return response()->json(['data' => $module], 201);
    }

    public function validateModule(string $moduleId, ModuleRegistry $registry): JsonResponse
    {
        Gate::authorize('modules.manage');

        return response()->json(['data' => $registry->validate($moduleId)]);
    }

    public function install(string $moduleId, ModuleRegistry $registry): JsonResponse
    {
        Gate::authorize('modules.manage');

        return response()->json(['data' => $registry->install($moduleId)]);
    }

    public function enable(string $moduleId, ModuleRegistry $registry): JsonResponse
    {
        Gate::authorize('modules.manage');

        return response()->json(['data' => $registry->enable($moduleId)]);
    }

    public function disable(string $moduleId, ModuleRegistry $registry): JsonResponse
    {
        Gate::authorize('modules.manage');

        return response()->json(['data' => $registry->disable($moduleId)]);
    }
}
