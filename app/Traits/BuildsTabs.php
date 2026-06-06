<?php

namespace App\Traits;

trait BuildsTabs
{
    /**
     * Group elements into tabs.
     *
     * Returns null if no tab structure is detected.
     * When tab_group (or 'tabs') elements exist, each acts as a parent.
     * All subsequent elements belong to that tab until the next tab_group.
     * The tab's heading and tab_name become the tab's metadata,
     * and its child elements are nested inside its 'items' or 'sections' array.
     */
    protected function buildTabsForCollection($elements, $tabType = 'tab_group', $childKey = 'sections')
    {
        $elementsCollection = collect($elements);
        
        $hasTabGroup = $elementsCollection->contains(fn($e) => ($e['type'] ?? '') === $tabType);

        if ($hasTabGroup) {
            $tabs            = [];
            $currentTabIndex = null;
            $ungrouped       = [];

            foreach ($elements as $element) {
                if (($element['type'] ?? '') === $tabType) {
                    $content = $element['content'] ?? $element['data'] ?? [];
                    
                    $tabs[] = [
                        'tab_name' => $content['tab_name'] ?? 'Tab',
                        'heading'  => $content['heading']  ?? null,
                        $childKey  => [],
                    ];
                    $currentTabIndex = count($tabs) - 1;
                } else {
                    if ($currentTabIndex !== null) {
                        $tabs[$currentTabIndex][$childKey][] = $element;
                    } else {
                        $ungrouped[] = $element;
                    }
                }
            }

            $result = $tabs;

            if (!empty($ungrouped)) {
                array_unshift($result, [
                    'tab_name' => 'Main',
                    'heading'  => null,
                    $childKey  => $ungrouped,
                ]);
            }

            return !empty($result) ? $result : null;
        }

        return null;
    }
}
