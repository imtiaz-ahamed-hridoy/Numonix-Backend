<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Traits\BuildsTabs;

class PageResource extends JsonResource
{
    use BuildsTabs;

    public function toArray($request)
    {
        $sections = $this->sections->sortBy('order')->map(function ($s) {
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
        })->values()->all();

        // ── Build tab-grouped structure ──────────────────────────────────────
        // Use the global BuildsTabs trait logic (looks for 'tab_group' by default)
        $tabs = $this->buildTabsForCollection($sections, 'tab_group', 'sections');

        // Fallback for legacy settings['tab_name'] if standard tabs didn't fire
        if (is_null($tabs)) {
            $hasLegacyTabs = collect($sections)->contains(fn($s) => !empty($s['settings']['tab_name']));
            if ($hasLegacyTabs) {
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
                $tabs = !empty($tabMap) ? array_values($tabMap) : null;
            }
        }

        $hasTabs = !is_null($tabs);

        // When tabs exist, remove tab_group dividers from flat sections
        $cleanSections = $hasTabs
            ? collect($sections)->filter(fn($s) => $s['type'] !== 'tab_group')->values()->all()
            : $sections;

        return [
            'id'         => $this->id,
            'title'      => $this->title,
            'slug'       => $this->slug,
            'subtitle'   => $this->subtitle,
            'hero_image' => $this->hero_image
                ? (str_starts_with($this->hero_image, 'http') ? $this->hero_image : url($this->hero_image))
                : null,
            'settings'   => $this->settings,
            'sections'   => $cleanSections,
            'tabs'       => $tabs,
            'has_tabs'   => $hasTabs,
        ];
    }
}
