<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnvironmentVariableResource;
use App\Models\EnvironmentVariable;
use App\Services\EnvironmentVariable\EnvironmentVariableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnvironmentVariableController extends Controller
{
    public function __construct(private EnvironmentVariableService $service) {}

    public function index(): JsonResponse
    {
        return response()->json(EnvironmentVariableResource::collection($this->service->getAll()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateVariable($request);
        $variable = $this->service->create($data, $request->user()?->id);

        return response()->json(new EnvironmentVariableResource($variable->load('user:id,name')), 201);
    }

    public function show(EnvironmentVariable $environmentVariable): JsonResponse
    {
        return response()->json(new EnvironmentVariableResource($environmentVariable->load('user:id,name')));
    }

    public function update(Request $request, EnvironmentVariable $environmentVariable): JsonResponse
    {
        $data = $this->validateVariable($request, $environmentVariable);
        $variable = $this->service->update($environmentVariable, $data);

        return response()->json(new EnvironmentVariableResource($variable->load('user:id,name')));
    }

    public function destroy(EnvironmentVariable $environmentVariable): JsonResponse
    {
        return response()->json(['success' => $this->service->delete($environmentVariable)]);
    }

    public function reveal(EnvironmentVariable $environmentVariable): JsonResponse
    {
        if ($environmentVariable->type === 'secret') {
            return response()->json([
                'message' => 'Secret values cannot be revealed.',
            ], 403);
        }

        return response()->json(['value' => $this->service->reveal($environmentVariable)])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return array{key: string, value?: ?string, type: 'secret'|'config', environments?: ?string, note?: ?string}
     */
    private function validateVariable(Request $request, ?EnvironmentVariable $variable = null): array
    {
        $uniqueKey = Rule::unique(EnvironmentVariable::class, 'key');

        if ($variable !== null) {
            $uniqueKey->ignore($variable);
        }

        return $request->validate([
            'key' => ['required', 'string', 'max:255', 'regex:/\A[A-Z0-9_]+\z/', $uniqueKey],
            'value' => [$variable === null ? 'required' : 'nullable', 'string'],
            'type' => ['required', Rule::in(['secret', 'config'])],
            'environments' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
