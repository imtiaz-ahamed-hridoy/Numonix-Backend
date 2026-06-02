<?php

namespace App\Http\Controllers\API\ContentPage;

use App\Models\ContentPage;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ContentPageController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the content pages.
     */
    public function index(Request $request)
    {
        $query = ContentPage::query();

        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('featured')) {
            $query->where('is_featured', $request->featured);
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
        }

        // Apply ordering
        $query->orderBy('order', 'asc')->orderBy('created_at', 'desc');

        $pages = $query->paginate($request->get('per_page', 15));

        return $this->ok('Content pages retrieved successfully', $pages);
    }

    /**
     * Store a newly created content page.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'status' => 'required|in:Active,Inactive',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'featured_image' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
            'is_featured' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, $validator->errors());
        }

        $data = $request->all();
        $data['slug'] = Str::slug($data['title']);
        $data['created_by'] = auth()->id();

        $page = ContentPage::create($data);

        return $this->ok('Content page created successfully', $page);
    }

    /**
     * Display the specified content page.
     */
    public function show($id)
    {
        $page = ContentPage::find($id);

        if (!$page) {
            return $this->error('Content page not found', 404);
        }

        return $this->ok('Content page retrieved successfully', $page);
    }

    /**
     * Update the specified content page.
     */
    public function update(Request $request, $id)
    {
        $page = ContentPage::find($id);

        if (!$page) {
            return $this->error('Content page not found', 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'status' => 'sometimes|required|in:Active,Inactive',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string|max:255',
            'featured_image' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
            'is_featured' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, $validator->errors());
        }

        $data = $request->all();
        
        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }
        
        $data['updated_by'] = auth()->id();

        $page->update($data);

        return $this->ok('Content page updated successfully', $page);
    }

    /**
     * Remove the specified content page.
     */
    public function destroy($id)
    {
        $page = ContentPage::find($id);

        if (!$page) {
            return $this->error('Content page not found', 404);
        }

        $page->delete();

        return $this->ok('Content page deleted successfully');
    }

    /**
     * Get all active content pages.
     */
    public function activePages()
    {
        $pages = ContentPage::active()->ordered()->get();

        return $this->ok('Active content pages retrieved successfully', $pages);
    }

    /**
     * Get featured content pages.
     */
    public function featuredPages()
    {
        $pages = ContentPage::active()->featured()->ordered()->get();

        return $this->ok('Featured content pages retrieved successfully', $pages);
    }

    /**
     * Get content page by slug.
     */
    public function getBySlug($slug)
    {
        $page = ContentPage::where('slug', $slug)->active()->first();

        if (!$page) {
            return $this->error('Content page not found', 404);
        }

        return $this->ok('Content page retrieved successfully', $page);
    }

    /**
     * Update page order.
     */
    public function updateOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pages' => 'required|array',
            'pages.*.id' => 'required|integer|exists:content_pages,id',
            'pages.*.order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, $validator->errors());
        }

        foreach ($request->pages as $page) {
            ContentPage::where('id', $page['id'])->update(['order' => $page['order']]);
        }

        return $this->ok('Page order updated successfully');
    }
}