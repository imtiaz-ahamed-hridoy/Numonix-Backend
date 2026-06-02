<?php

namespace App\Http\Controllers\Web\Backend\Dynamic;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;
use App\Models\DynamicPage as ModelsDynamicPage;

class DynamicPage extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = ModelsDynamicPage::latest()
                ->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($data) {
                    return '<div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                    <a href="' . route('page.edit', ['id' => $data->id]) . '" type="button" class="btn btn-primary fs-14 text-white edit-icn" title="Edit">
                                        <i class="fe fe-edit"></i>
                                    </a>
                                </div>';
                })
                ->editColumn('page_content', function ($data) {
                    return str($data->page_content)->stripTags()->limit(120);
                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('backend.layouts.dynamic.index');
    }

    public function create()
    {
        return view('backend.layouts.dynamic.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'page_title' => ['required', 'string', 'max:255'],
            'page_content' => ['required', 'string'],
            'page_slug' => ['required', 'string', 'max:255', 'unique:dynamic_pages,page_slug'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        try {
            ModelsDynamicPage::create($validated);
            return redirect()->route('page.index')->with('t-success', 'Page Created Successfully');
        } catch (\Exception $exception) {
            return redirect()->route('page.index')->with('t-error', 'Failed to Create Page');
        }
    }

    public function edit($id)
    {
        $data = ModelsDynamicPage::findOrFail($id);
        return view('backend.layouts.dynamic.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'page_title' => ['required', 'string', 'max:255'],
            'page_content' => ['required', 'string'],
            'page_slug' => ['required', 'string', 'max:255', Rule::unique('dynamic_pages', 'page_slug')->ignore($id)],
            'status' => ['required', 'in:Active,Inactive'],
        ]);
        try {
            ModelsDynamicPage::findOrFail($id)->update($validated);
            return redirect()->route('page.index')->with('t-success', 'Page Updated Successfully');
        } catch (\Exception $exception) {
            return redirect()->route('page.index')->with('t-error', 'Failed to Page Update');
        }
    }

    public function destroy($id)
    {
        try {
            ModelsDynamicPage::findOrFail($id)->delete();

            return response()->json([
                't-success' => true,
                'message' => 'Deleted successfully.',
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                't-success' => false,
                'message' => 'Failed to delete page.',
            ], 500);
        }
    }
}
