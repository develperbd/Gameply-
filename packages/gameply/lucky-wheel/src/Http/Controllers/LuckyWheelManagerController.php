<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Http\Controllers;

use Gameply\LuckyWheel\Domain\WheelConfiguration;
use Gameply\LuckyWheel\Models\LuckyWheelSegment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

final class LuckyWheelManagerController
{
    public function index(): View
    {
        Gate::authorize('lucky-wheel.manage');

        return view('lucky-wheel::manage', [
            'segments' => LuckyWheelSegment::query()->orderBy('sort_order')->orderBy('segment_key')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('lucky-wheel.manage');
        $validated = $this->validateSegment($request, true);

        $segment = DB::transaction(function () use ($validated): LuckyWheelSegment {
            $segment = LuckyWheelSegment::query()->create($validated);
            $this->validateCurrentConfiguration();

            return $segment;
        });

        return response()->json(['data' => $segment], 201);
    }

    public function update(Request $request, LuckyWheelSegment $segment): JsonResponse
    {
        Gate::authorize('lucky-wheel.manage');
        $validated = $this->validateSegment($request, false);

        DB::transaction(function () use ($segment, $validated): void {
            $segment->fill($validated)->save();
            $this->validateCurrentConfiguration();
        });

        return response()->json(['data' => $segment->refresh()]);
    }

    public function status(Request $request, LuckyWheelSegment $segment): JsonResponse
    {
        Gate::authorize('lucky-wheel.manage');
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($segment, $validated): void {
            $segment->forceFill(['is_active' => (bool) $validated['is_active']])->save();
            $this->validateCurrentConfiguration();
        });

        return response()->json(['data' => $segment->refresh()]);
    }

    private function validateSegment(Request $request, bool $creating): array
    {
        $rules = [
            'label' => ['required', 'string', 'min:1', 'max:60'],
            'weight' => ['required', 'integer', 'min:1', 'max:100000'],
            'practice_score' => ['required', 'integer', 'min:0', 'max:1000'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];

        if ($creating) {
            $rules['segment_key'] = ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,39}$/', 'unique:lucky_wheel_segments,segment_key'];
        }

        return $request->validate($rules);
    }

    private function validateCurrentConfiguration(): void
    {
        $segments = LuckyWheelSegment::query()->get()->map(
            static fn (LuckyWheelSegment $segment): array => $segment->only([
                'segment_key',
                'label',
                'weight',
                'practice_score',
                'color',
                'sort_order',
                'is_active',
            ]),
        )->all();

        try {
            WheelConfiguration::canonicalize($segments);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['segments' => $exception->getMessage()]);
        }
    }
}
