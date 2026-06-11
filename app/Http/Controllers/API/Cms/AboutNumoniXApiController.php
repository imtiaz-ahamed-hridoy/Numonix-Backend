<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\AboutNumoniX;
use App\Traits\ApiResponse;

class AboutNumoniXApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $about = AboutNumoniX::with('sections.items')->first();

            if (!$about) {
                return $this->success('About NumoniX fetched successfully.', [
                    'heading'  => '',
                    'sections' => [],
                ]);
            }

            return $this->success('About NumoniX fetched successfully.', [
                'title'    => $about->title,
                'heading'  => $about->heading,
                'sections' => $about->sections->map(function ($section) {
                    return [
                        'heading'     => $section->heading,
                        'description' => $section->description,
                        'points'      => $section->items->pluck('body'),
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch About NumoniX.', 500);
        }
    }
}
