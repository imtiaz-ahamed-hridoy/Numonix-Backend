<?php

namespace App\Http\Controllers\Web\Backend\Categories;

use App\Http\Controllers\Controller;
use App\Models\Categories;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Categories::latest()->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('status', function ($row) {
                    return $row->status == 1
                        ? '<span class="badge bg-success">Active</span>'
                        : '<span class="badge bg-danger">Inactive</span>';
                })

                ->addColumn('type', function ($row) {
                    return ucfirst($row->type ?? 'N/A');
                })

                ->addColumn('parent_category_id', function ($row) {
                    return $row->parentCategory ? $row->parentCategory->name : '<span class="text-muted">N/A</span>';
                })

                ->addColumn('action', function ($row) {
                    $edit = '<a href="' . route('category.edit', $row->id) . '" class="btn btn-sm btn-primary me-1">Edit</a>';
                    $delete = '<button onclick="showDeleteConfirm(' . $row->id . ')" class="btn btn-sm btn-danger">Delete</button>';
                    return $edit . $delete;
                })

                ->rawColumns(['status', 'action', 'parent_category_id'])
                ->make(true);
        }

        return view('backend.layouts.categories.index');
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Categories::where('parent_category_id', null)->get();
        return view('backend.layouts.categories.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate user input
        $validated = $request->validate([
            'name'                 => 'required|string|max:255',
            'slug'                 => 'required|string|max:255|unique:categories,slug',
            'type'                 => 'required|string|max:255',
            'parent_category_id'   => 'nullable|exists:categories,id',
            'status'               => 'required|in:0,1',
        ]);

        try {

            // Normalize slug (optional: ensure consistency)
            $validated['slug'] = Str::slug($validated['slug']);

            // Create new category
            Categories::create([
                'name'                => $validated['name'],
                'slug'                => $validated['slug'],
                'type'                => $validated['type'],
                'status'              => $validated['status'],
                'parent_category_id'  => $validated['parent_category_id'] ?? null,
            ]);

            return redirect()
                ->route('category.index')
                ->with('t-success', 'Category created successfully.');
        } catch (\Exception $e) {

            return redirect()
                ->back()
                ->withInput()
                ->with('t-error', 'Something went wrong while saving the category!');
        }
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = Categories::findOrFail($id);
        $parentCategory = Categories::where('parent_category_id', null)->get();
        return view('backend.layouts.categories.edit', compact('data', 'parentCategory'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $category = Categories::findOrFail($id);

        // Validation
        $validated = $request->validate([
            'name'                 => 'required|string|max:255',
            'slug'                 => 'required|string|max:255|unique:categories,slug,' . $category->id,
            'type'                 => 'required|string|max:255',
            'parent_category_id'   => 'nullable|exists:categories,id',
            'status'               => 'required|in:0,1',
        ]);

        try {
            // Normalize slug
            $validated['slug'] = Str::slug($validated['slug']);

            // Prevent a category from being its own parent
            if ($validated['parent_category_id'] == $category->id) {
                return redirect()->back()
                    ->withInput()
                    ->with('t-error', 'A category cannot be its own parent.');
            }

            // Update category
            $category->update([
                'name'                => $validated['name'],
                'slug'                => $validated['slug'],
                'type'                => $validated['type'],
                'status'              => $validated['status'],
                'parent_category_id'  => $validated['parent_category_id'] ?? null,
            ]);

            return redirect()->route('category.index')
                ->with('t-success', 'Category updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('t-error', 'Something went wrong while updating the category!');
        }
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = Categories::findOrFail($id);

        try {
            // Optional: check if this category has child categories
            $childCount = Categories::where('parent_category_id', $category->id)->count();
            if ($childCount > 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete category with child categories. Reassign or remove them first.'
                ], 400);
            }

            $category->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Category deleted successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong while deleting the category!'
            ], 500);
        }
    }
}
