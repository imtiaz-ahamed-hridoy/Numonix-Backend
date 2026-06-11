<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\PrivacyPolicy;
use App\Traits\ApiResponse;

class PrivacyPolicyApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $privacy = PrivacyPolicy::with('sections')->first();

            if (!$privacy) {
                return $this->success('Privacy Policy fetched successfully.', [
                    'last_updated' => null,
                    'sections'     => []
                ]);
            }

            return $this->success('Privacy Policy fetched successfully.', [
                'title'        => $privacy->title,
                'last_updated' => $privacy->last_updated_label,
                'sections'     => $privacy->sections->map(function ($section) {
                    return [
                        'section_number' => $section->section_number,
                        'title'          => $section->title,
                        'body'           => $section->body,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch Privacy Policy.', 500);
        }
    }
}
