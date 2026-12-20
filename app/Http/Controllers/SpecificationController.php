<?php

namespace App\Http\Controllers;

use App\Models\Specification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SpecificationController extends Controller
{
    public function index()
    {
        $specifications = Specification::where('is_filterable', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with(['values' => function ($q) {
                $q->select('specification_id', 'value')->distinct();
            }])
            ->get();

        return response()->json([
            'specifications' => $specifications,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:specifications,slug',
            'type' => 'nullable|string|in:text,number,boolean,select',
            'unit' => 'nullable|string|max:50',
            'is_filterable' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $validated['type'] = $validated['type'] ?? 'text';
        $validated['is_filterable'] = $validated['is_filterable'] ?? true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $spec = Specification::create($validated);

        return response()->json([
            'specification' => $spec,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $spec = Specification::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:specifications,slug,' . $spec->id,
            'type' => 'sometimes|string|in:text,number,boolean,select',
            'unit' => 'nullable|string|max:50',
            'is_filterable' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0',
        ]);

        $spec->update($validated);

        return response()->json([
            'specification' => $spec,
        ]);
    }

    public function destroy($id)
    {
        $spec = Specification::findOrFail($id);
        $spec->delete();

        return response()->json(['message' => 'Specification deleted']);
    }
}
