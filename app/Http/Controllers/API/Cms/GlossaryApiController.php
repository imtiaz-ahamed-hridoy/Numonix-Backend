<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\Glossary;
use App\Traits\ApiResponse;

class GlossaryApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $glossary = Glossary::with('terms')->first();

            if (!$glossary) {
                return $this->success('Glossary fetched successfully.', [
                    'terms' => []
                ]);
            }

            return $this->success('Glossary fetched successfully.', [
                'title' => $glossary->title,
                'terms' => $glossary->terms->map(function ($term) {
                    return [
                        'term'       => $term->term,
                        'definition' => $term->definition,
                    ];
                })
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch Glossary.', 500);
        }
    }
}
