<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\TermsConditions;
use App\Traits\ApiResponse;

class TermsConditionsApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $terms = TermsConditions::with('sections')->first();

            if (!$terms) {
                return $this->success('Terms & Conditions fetched successfully.', [
                    'last_updated' => null,
                    'sections'     => []
                ]);
            }

            return $this->success('Terms & Conditions fetched successfully.', [
                'title'        => $terms->title,
                'last_updated' => $terms->last_updated_label,
                'sections'     => $terms->sections->map(function ($section) {
                    return [
                        'section_number' => $section->section_number,
                        'title'          => $section->title,
                        'body'           => $section->body,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch Terms & Conditions.', 500);
        }
    }
}
