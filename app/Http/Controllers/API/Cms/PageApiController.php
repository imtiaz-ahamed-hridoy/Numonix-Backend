<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Page;
use App\Http\Resources\PageResource;

class PageApiController extends Controller
{
    public function index()
    {
        $pages = Page::where('published', true)->orderBy('order')->get();
        return PageResource::collection($pages);
    }

    public function show($slug)
    {
        $page = Page::where('slug', $slug)->where('published', true)->with('sections')->firstOrFail();
        return new PageResource($page);
    }
}
