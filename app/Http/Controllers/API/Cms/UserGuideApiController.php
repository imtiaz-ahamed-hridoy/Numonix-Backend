<?php

namespace App\Http\Controllers\API\Cms;

use App\Http\Controllers\Controller;
use App\Models\Cms\UserGuide;
use App\Traits\ApiResponse;

class UserGuideApiController extends Controller
{
    use ApiResponse;

    public function index()
    {
        try {
            $tabs = UserGuide::with('sections.items')->get();

            $formattedTabs = $tabs->map(function ($tab) {
                if ($tab->tab === 'harmonic_builder') {
                    return [
                        'tab'        => $tab->tab,
                        'label'      => 'Harmonic Builder',
                        'heading'    => $tab->heading,
                        'intro_text' => $tab->intro_text,
                        'points'     => $tab->sections->flatMap(function ($section) {
                            return $section->items->pluck('body');
                        })->values(),
                    ];
                }

                return [
                    'tab'        => $tab->tab,
                    'label'      => 'Getting Started',
                    'heading'    => $tab->heading,
                    'intro_text' => $tab->intro_text,
                    'sections'   => $tab->sections->map(function ($section) {
                        return [
                            'heading' => $section->heading,
                            'items'   => $section->items->map(function ($item) {
                                return [
                                    'title' => $item->title,
                                    'body'  => $item->body,
                                ];
                            }),
                        ];
                    }),
                ];
            });

            return $this->success('User Guide fetched successfully.', [
                'tabs' => $formattedTabs
            ]);
        } catch (\Exception $e) {
            return $this->error('Failed to fetch User Guide.', 500);
        }
    }
}
