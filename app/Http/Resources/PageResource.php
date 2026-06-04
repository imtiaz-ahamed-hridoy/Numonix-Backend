<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PageResource extends JsonResource
{
    public function toArray($request)
    {
        $sections = $this->sections->map(function ($s) {
            $content = $s->content;

            // Ensure any file_url stored in content is an absolute URL
            if (!empty($content['file_url']) && !str_starts_with($content['file_url'], 'http')) {
                $content['file_url'] = url($content['file_url']);
            }

            // Normalization/Alias compatibility for Glossary list types:
            // Ensures both 'title'/'body' and 'term'/'definition' are present
            if (in_array($s->type, ['glossary_list', 'complete_glossary'], true)) {
                if (isset($content['items']) && is_array($content['items'])) {
                    $content['items'] = array_map(function ($item) {
                        $title = $item['title'] ?? $item['term'] ?? '';
                        $body  = $item['body']  ?? $item['definition'] ?? '';
                        return [
                            'title'      => $title,
                            'body'       => $body,
                            'term'       => $title,
                            'definition' => $body,
                        ];
                    }, $content['items']);
                }
            }

            return [
                'id'       => $s->id,
                'type'     => $s->type,
                'order'    => $s->order,
                'content'  => $content,
                'settings' => $s->settings,
            ];
        })->values();

        // ── Build tab-grouped structure ──────────────────────────────────────
        // Supports both:
        //   (a) New approach: `tab_group` element type as a tab divider
        //   (b) Legacy approach: settings['tab_name'] on any section
        $tabs = $this->buildTabs($sections);

        return [
            'id'       => $this->id,
            'title'    => $this->title,
            'slug'     => $this->slug,
            'subtitle' => $this->subtitle,
            'hero_image' => $this->hero_image
                ? (str_starts_with($this->hero_image, 'http') ? $this->hero_image : url($this->hero_image))
                : null,
            'settings'   => $this->settings,
            'sections'   => $sections,      // flat list (always present)
            'tabs'       => $tabs,          // grouped by tab (null if no tabs defined)
            'has_tabs'   => !is_null($tabs),
        ];
    }

    /**
     * Group sections into tabs.
     *
     * Returns null if no tab structure is detected (so the frontend
     * knows to render a flat page rather than tab navigation).
     *
     * Supports two conventions:
     *  1. A `tab_group` type section acts as a tab divider; sections after it
     *     belong to that tab until the next tab_group.
     *  2. Legacy: a section's settings['tab_name'] groups it into a named tab.
     */
    private function buildTabs($sections): ?array
    {
        // ── Approach (a): tab_group element types ─────────────────────────────
        $hasTabGroup = $sections->contains(fn($s) => $s['type'] === 'tab_group');

        if ($hasTabGroup) {
            $tabs           = [];
            $currentTab     = null;
            $ungrouped      = [];

            foreach ($sections as $section) {
                if ($section['type'] === 'tab_group') {
                    // This section IS the tab definition
                    $currentTab = [
                        'tab_name' => $section['content']['tab_name'] ?? 'Tab',
                        'heading'  => $section['content']['heading']  ?? null,
                        'sections' => [],
                    ];
                    $tabs[] = &$currentTab;
                } else {
                    if ($currentTab !== null) {
                        $currentTab['sections'][] = $section;
                    } else {
                        // Sections before the first tab_group are ungrouped
                        $ungrouped[] = $section;
                    }
                }
            }

            // Clean up references
            $result = [];
            foreach ($tabs as $tab) {
                $result[] = $tab;
            }

            // Prepend ungrouped as a virtual tab if any exist
            if (!empty($ungrouped)) {
                array_unshift($result, [
                    'tab_name' => 'Main',
                    'heading'  => null,
                    'sections' => $ungrouped,
                ]);
            }

            return !empty($result) ? $result : null;
        }

        // ── Approach (b): legacy settings['tab_name'] ─────────────────────────
        $hasLegacyTabs = $sections->contains(fn($s) => !empty($s['settings']['tab_name']));

        if ($hasLegacyTabs) {
            $tabs   = [];
            $tabMap = [];

            foreach ($sections as $section) {
                $tabName = $section['settings']['tab_name'] ?? null;
                if ($tabName) {
                    if (!isset($tabMap[$tabName])) {
                        $tabMap[$tabName] = [
                            'tab_name' => $tabName,
                            'heading'  => $section['settings']['title'] ?? null,
                            'sections' => [],
                        ];
                    }
                    $tabMap[$tabName]['sections'][] = $section;
                }
            }

            return !empty($tabMap) ? array_values($tabMap) : null;
        }

        return null;
    }
}
