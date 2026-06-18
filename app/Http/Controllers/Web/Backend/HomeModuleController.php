<?php

namespace App\Http\Controllers\Web\Backend;

use App\Http\Controllers\Controller;
use App\Models\HomeModule;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class HomeModuleController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = HomeModule::query()
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC');

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('title', function (HomeModule $module) {
                    $iconHtml = '';
                    if ($module->icon && file_exists(public_path($module->icon))) {
                        $iconHtml = "<img src='" . url($module->icon) . "' alt='' style='width:20px;height:20px;object-fit:contain;vertical-align:middle' class='me-1'> ";
                    }
                    return $iconHtml . e($module->title);
                })
                ->editColumn('is_premium', function (HomeModule $module) {
                    return $module->is_premium
                        ? "<span class='badge bg-danger'><i class='fa fa-lock'></i> Premium</span>"
                        : "<span class='badge bg-success'><i class='fa fa-unlock'></i> Free</span>";
                })
                ->editColumn('is_active', function (HomeModule $module) {
                    return $module->is_active
                        ? "<span class='badge bg-success'>Active</span>"
                        : "<span class='badge bg-secondary'>Inactive</span>";
                })
                ->editColumn('badge_text', function (HomeModule $module) {
                    if (!$module->badge_text) return '-';
                    $color = $module->badge_color ?? '#6B7280';
                    return "<span class='badge' style='background:{$color};color:#fff'>{$module->badge_text}</span>";
                })
                ->addColumn('action', function (HomeModule $module) {
                    return '
                        <a href="' . route('home-module.edit', $module->id) . '" class="btn btn-sm btn-primary"><i class="fa fa-edit"></i></a>
                        <button class="btn btn-sm btn-danger" onclick="deleteModule(' . $module->id . ')"><i class="fa fa-trash"></i></button>
                    ';
                })
                ->rawColumns(['title', 'is_premium', 'is_active', 'badge_text', 'action'])
                ->make(true);
        }

        return view('backend.layouts.home-module.index');
    }

    public function create()
    {
        return view('backend.layouts.home-module.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'description'  => 'required|string',
            'icon'         => 'nullable|file|max:512',
            'badge_text'   => 'nullable|string|max:50',
            'badge_color'  => 'nullable|string|max:20',
            'cta_text'     => 'required|string|max:50',
            'accent_color' => 'nullable|string|max:20',
            'is_premium'   => 'nullable|boolean',
            'is_active'    => 'nullable|boolean',
            'sort_order'   => 'nullable|integer|min:0',
        ]);

        // Handle SVG upload (optional — seeder provides defaults)
        if ($request->hasFile('icon')) {
            $validated['icon'] = $this->uploadIcon($request);
        } else {
            unset($validated['icon']);
        }

        $validated['is_premium'] = $request->boolean('is_premium');
        $validated['is_active']  = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        // module_type and module_key are managed via seeder only
        $validated['module_type'] = 'external';
        $validated['module_key']  = 'custom_' . \Illuminate\Support\Str::slug($validated['title'], '_');

        HomeModule::create($validated);

        return redirect()->route('home-module.index')
            ->with('success', 'Module created successfully.');
    }

    public function edit($id)
    {
        $module = HomeModule::findOrFail($id);
        return view('backend.layouts.home-module.edit', compact('module'));
    }

    public function update(Request $request, $id)
    {
        $module = HomeModule::findOrFail($id);

        $rules = [
            'title'        => 'required|string|max:255',
            'description'  => 'required|string',
            'icon'         => 'nullable|file|max:512',
            'badge_text'   => 'nullable|string|max:50',
            'badge_color'  => 'nullable|string|max:20',
            'cta_text'     => 'required|string|max:50',
            'accent_color' => 'nullable|string|max:20',
            'is_premium'   => 'nullable|boolean',
            'is_active'    => 'nullable|boolean',
            'sort_order'   => 'nullable|integer|min:0',
        ];

        $validated = $request->validate($rules);

        // Handle SVG upload (only if new file provided)
        if ($request->hasFile('icon')) {
            // Delete old icon file
            if ($module->icon && file_exists(public_path($module->icon))) {
                @unlink(public_path($module->icon));
            }
            $validated['icon'] = $this->uploadIcon($request);
        } else {
            unset($validated['icon']); // Keep existing icon
        }

        $validated['is_premium'] = $request->boolean('is_premium');
        $validated['is_active']  = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        // Don't touch module_type / module_key on update
        $module->update($validated);

        return redirect()->route('home-module.index')
            ->with('success', 'Module updated successfully.');
    }

    public function destroy($id)
    {
        $module = HomeModule::findOrFail($id);

        // Delete icon file
        if ($module->icon && file_exists(public_path($module->icon))) {
            @unlink(public_path($module->icon));
        }

        $module->delete();

        return response()->json(['success' => true, 'message' => 'Module deleted successfully.']);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ----------------------------------------------------------------*/

    /**
     * Upload the SVG icon file to public/uploads/home-modules/.
     */
    private function uploadIcon(Request $request): string
    {
        $file = $request->file('icon');

        // Validate SVG by extension (mimes:svg is unreliable on production servers)
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== 'svg') {
            abort(422, 'Only SVG files are allowed.');
        }

        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $file->move(public_path('uploads/home-modules'), $filename);

        return 'uploads/home-modules/' . $filename;
    }
}
