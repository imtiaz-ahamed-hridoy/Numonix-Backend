@extends('layouts.app')

@php
    $sections = $page->sections()->orderBy('order', 'asc')->get();
    $hasTabs = $sections->contains(fn($s) => $s->type === 'tab_group');
    $tabs = [];
    $currentTab = null;
    $ungrouped = [];

    if ($hasTabs) {
        foreach ($sections as $section) {
            $content = is_string($section->content) ? json_decode($section->content, true) : ($section->content ?? []);
            if ($section->type === 'tab_group') {
                $tabName = $content['tab_name'] ?? 'Tab';
                $currentTab = [
                    'tab_slug' => Str::slug($tabName),
                    'tab_name' => $tabName,
                    'heading'  => $content['heading'] ?? null,
                    'sections' => [],
                ];
                $tabs[] = $currentTab;
            } else {
                if ($currentTab !== null) {
                    // Append section to the last tab in the array
                    $tabs[count($tabs) - 1]['sections'][] = $section;
                } else {
                    $ungrouped[] = $section;
                }
            }
        }
    }
@endphp

@section('content')
<div class="max-w-md mx-auto p-5 bg-gray-50 min-h-screen shadow-lg border-x border-gray-200">
    <div class="flex items-center justify-between mb-4">
        <a href="javascript:history.back()" class="w-8 h-8 flex items-center justify-center rounded-full bg-white shadow-sm border border-gray-100 text-gray-500 hover:bg-gray-100 transition-colors">←</a>
        <h1 class="text-lg font-bold text-gray-900 text-center flex-1 pr-8">{{ $page->title }}</h1>
    </div>

    @if(!empty($page->subtitle))
        <p class="text-sm text-center text-gray-500 mb-6 -mt-3 leading-relaxed">{{ $page->subtitle }}</p>
    @endif

    {{-- ── TAB NAVIGATION ─────────────────────────────────────────────── --}}
    @if($hasTabs)
        <div class="border-b border-gray-200 mb-5 overflow-x-auto">
            <nav class="flex space-x-2 pb-1" aria-label="Tabs">
                @if(!empty($ungrouped))
                    <button onclick="switchTab('main')" id="tab-btn-main" 
                        class="tab-btn whitespace-nowrap px-3.5 py-2 font-semibold text-sm border-b-2 transition-all border-blue-500 text-blue-600">
                        Main
                    </button>
                @endif
                @foreach($tabs as $index => $tab)
                    @php
                        $isActive = empty($ungrouped) && $index === 0;
                    @endphp
                    <button onclick="switchTab('{{ $tab['tab_slug'] }}')" id="tab-btn-{{ $tab['tab_slug'] }}" 
                        class="tab-btn whitespace-nowrap px-3.5 py-2 font-semibold text-sm border-b-2 transition-all {{ $isActive ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        {{ $tab['tab_name'] }}
                    </button>
                @endforeach
            </nav>
        </div>
    @endif

    {{-- ── SECTIONS WRAPPER ───────────────────────────────────────────── --}}
    <div class="mt-2">
        @if(!$hasTabs)
            {{-- Flat list layout --}}
            @foreach($sections as $section)
                @include('pages.partials.section', ['section' => $section])
            @endforeach
        @else
            {{-- Tabbed layout --}}
            @if(!empty($ungrouped))
                <div id="tab-content-main" class="tab-content block space-y-4">
                    @foreach($ungrouped as $section)
                        @include('pages.partials.section', ['section' => $section])
                    @endforeach
                </div>
            @endif

            @foreach($tabs as $index => $tab)
                @php
                    $isTabActive = empty($ungrouped) && $index === 0;
                @endphp
                <div id="tab-content-{{ $tab['tab_slug'] }}" class="tab-content {{ $isTabActive ? 'block' : 'hidden' }} space-y-4">
                    @if(!empty($tab['heading']))
                        <h3 class="text-base font-bold text-gray-900 mb-1 pl-1 border-l-3 border-blue-500">{{ $tab['heading'] }}</h3>
                    @endif
                    @foreach($tab['sections'] as $section)
                        @include('pages.partials.section', ['section' => $section])
                    @endforeach
                </div>
            @endforeach
        @endif
    </div>
</div>

@if($hasTabs)
<script>
    function switchTab(tabSlug) {
        // Hide all tab content
        document.querySelectorAll('.tab-content').forEach(el => {
            el.classList.replace('block', 'hidden');
        });
        
        // Show selected tab content
        const activeContent = document.getElementById('tab-content-' + tabSlug);
        if (activeContent) {
            activeContent.classList.replace('hidden', 'block');
        }

        // Reset all tab button styles
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');
        });

        // Set active tab button style
        const activeBtn = document.getElementById('tab-btn-' + tabSlug);
        if (activeBtn) {
            activeBtn.classList.remove('border-transparent', 'text-gray-500');
            activeBtn.classList.add('border-blue-500', 'text-blue-600');
        }
    }
</script>
@endif
@endsection
