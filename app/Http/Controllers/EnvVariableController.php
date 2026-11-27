<?php

namespace App\Http\Controllers;

use App\Models\EnvVariable;
use Illuminate\Http\Request;

class EnvVariableController extends Controller
{
    private const TYPES = ['auth', 'google_api', 'app', 'other'];

    /**
     * List all variables grouped by type.
     */
    public function index()
    {
        $grouped = EnvVariable::orderBy('type')->orderBy('key')->get()->groupBy('type');

        // Ensure all type groups are present even if empty
        $groups = collect(self::TYPES)->mapWithKeys(fn ($t) => [$t => $grouped->get($t, collect())]);

        return view('settings.env', compact('groups'));
    }

    /**
     * Store a new variable.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'key'          => ['required', 'string', 'regex:/^[A-Z0-9_]+$/', 'unique:environment_variables,key'],
            'value'        => ['nullable', 'string'],
            'type'         => ['required', 'in:' . implode(',', self::TYPES)],
            'environments' => ['nullable', 'string'],
            'note'         => ['nullable', 'string', 'max:255'],
            'is_secret'    => ['boolean'],
            'is_required'  => ['boolean'],
        ]);

        $data['is_secret']    = $request->boolean('is_secret');
        $data['is_required']  = $request->boolean('is_required');
        $data['environments'] = $data['environments'] ?? 'all';

        EnvVariable::create($data);

        return back()->with('success', "Variable <strong>{$data['key']}</strong> created.");
    }

    /**
     * Update an existing variable.
     */
    public function update(Request $request, EnvVariable $envVariable)
    {
        $data = $request->validate([
            'value'        => ['nullable', 'string'],
            'type'         => ['required', 'in:' . implode(',', self::TYPES)],
            'environments' => ['nullable', 'string'],
            'note'         => ['nullable', 'string', 'max:255'],
            'is_secret'    => ['boolean'],
            'is_required'  => ['boolean'],
        ]);

        $data['is_secret']    = $request->boolean('is_secret');
        $data['is_required']  = $request->boolean('is_required');
        $data['environments'] = $data['environments'] ?? 'all';

        // If the value field was left blank on a secret, keep the old value
        if ($envVariable->is_secret && is_null($data['value'])) {
            unset($data['value']);
        }

        $envVariable->update($data);

        return back()->with('success', "Variable <strong>{$envVariable->key}</strong> updated.");
    }

    /**
     * Delete a variable.
     */
    public function destroy(EnvVariable $envVariable)
    {
        $key = $envVariable->key;
        $envVariable->delete();

        return back()->with('success', "Variable <strong>{$key}</strong> deleted.");
    }
}
