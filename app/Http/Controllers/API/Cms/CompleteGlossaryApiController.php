<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\CompleteGlossary;
use App\Traits\ApiResponse;

class CompleteGlossaryApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $glossary = CompleteGlossary::with('sections.items')->first();

            if (!$glossary) {
                return $this->success('Complete Glossary fetched successfully.', [
                    'sections' => []
                ]);
            }

            return $this->success('Complete Glossary fetched successfully.', [
                'title'    => $glossary->title,
                'sections' => $glossary->sections->map(function ($section) {
                    return [
                        'label' => $section->label,
                        'items' => $section->items->map(function ($item) {
                            return [
                                'title' => $item->title,
                                'body'  => $item->body,
                            ];
                        })
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch Complete Glossary.', 500);
        }
    }
}
