@php
    $content = is_string($section->content) ? json_decode($section->content, true) : ($section->content ?? []);
@endphp

@if($section->type === 'title')
    <h1 class="text-2xl font-bold text-gray-900 mt-4 mb-2">{{ $content['text'] ?? '' }}</h1>

@elseif($section->type === 'subtitle')
    <h2 class="text-xl font-semibold text-gray-800 mt-3 mb-2">{{ $content['text'] ?? '' }}</h2>

@elseif($section->type === 'section_label')
    <div class="text-xs uppercase font-bold text-blue-600 tracking-wider mt-4 mb-1">{{ $content['text'] ?? '' }}</div>

@elseif($section->type === 'text' || $section->type === 'rich_text')
    <p class="text-gray-600 leading-relaxed mb-4 whitespace-pre-line">{{ $content['text'] ?? '' }}</p>

@elseif($section->type === 'highlight_text')
    <div class="my-4 p-4 bg-indigo-50 border-l-4 border-indigo-500 rounded-r text-indigo-900 font-medium text-center whitespace-pre-line">
        {{ $content['text'] ?? '' }}
    </div>

@elseif($section->type === 'quote')
    <blockquote class="border-l-4 border-gray-300 pl-4 italic text-gray-600 my-4">
        "{{ $content['text'] ?? '' }}"
        @if(!empty($content['attribution']))
            <span class="block text-xs font-semibold text-gray-500 mt-1">— {{ $content['attribution'] }}</span>
        @endif
    </blockquote>

@elseif($section->type === 'bullet_list')
    <ul class="list-disc list-inside text-gray-700 my-3 space-y-1.5 pl-2">
        @foreach($content['items'] ?? [] as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>

@elseif($section->type === 'checklist')
    <div class="space-y-2 my-3 pl-2">
        @foreach($content['items'] ?? [] as $item)
            <label class="flex items-start gap-2.5 text-gray-700 cursor-pointer">
                <input type="checkbox" class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500" @checked($item['checked'] ?? false)>
                <span>{{ $item['text'] ?? ($item ?? '') }}</span>
            </label>
        @endforeach
    </div>

@elseif($section->type === 'faq_block')
    @php
        $faqSection = $content['section'] ?? '';
        $colsLg = (int)($content['cols_lg'] ?? 3);
        $colsMd = (int)($content['cols_md'] ?? 2);
        $maxItems = $content['max_items'] ?? null;

        $faqQuery = \App\Models\Faq::where('status', 'Active');
        if (!empty($faqSection)) {
            $faqQuery->where('section', $faqSection);
        }
        if (!empty($maxItems) && is_numeric($maxItems)) {
            $faqQuery->limit((int)$maxItems);
        }
        $faqs = $faqQuery->orderBy('id')->get();

        // Grid classes
        $lgCol = $colsLg === 4 ? 'lg:grid-cols-4' : ($colsLg === 2 ? 'lg:grid-cols-2' : ($colsLg === 1 ? 'lg:grid-cols-1' : 'lg:grid-cols-3'));
        $mdCol = $colsMd === 3 ? 'md:grid-cols-3' : ($colsMd === 1 ? 'md:grid-cols-1' : 'md:grid-cols-2');
    @endphp

    @if(!empty($faqSection))
        <h3 class="text-base font-bold text-gray-900 mb-3 pl-1">{{ $faqSection }}</h3>
    @endif

    @if($faqs->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-1 {{ $mdCol }} {{ $lgCol }} gap-4 my-4">
            @foreach($faqs as $faq)
                <div class="faq-card rounded-xl border border-gray-200 bg-white shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden">
                    <button class="faq-question w-full px-4 py-3.5 text-left flex items-center justify-between gap-3 hover:bg-gray-50 transition-colors"
                            onclick="this.closest('.faq-card').classList.toggle('active')">
                        <span class="text-sm font-semibold text-gray-900 leading-snug flex-1">{{ $faq->question }}</span>
                        <svg class="faq-chevron w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div class="faq-answer max-h-0 overflow-hidden transition-all duration-300 ease-in-out">
                        <div class="px-4 pb-4 pt-1 text-sm text-gray-600 leading-relaxed border-t border-gray-100">
                            {{ $faq->answer }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <style>
            .faq-card.active .faq-chevron {
                transform: rotate(180deg);
            }
            .faq-card.active .faq-answer {
                max-height: 500px;
            }
        </style>
    @else
        <div class="my-4 p-4 bg-gray-50 border border-gray-200 rounded-xl text-center text-sm text-gray-500">
            No FAQs available{{ !empty($faqSection) ? ' for "' . e($faqSection) . '"' : '' }}.
        </div>
    @endif

@elseif($section->type === 'card_list')
    <div class="grid gap-3.5 my-4">
        @foreach($content['items'] ?? $content['cards'] ?? [] as $item)
            <div class="p-4 rounded-xl border border-gray-200 bg-white shadow-sm hover:shadow-md transition-shadow">
                <h4 class="font-semibold text-gray-900 text-sm mb-1">{{ $item['title'] ?? '' }}</h4>
                <p class="text-gray-600 text-sm leading-relaxed">{{ $item['body'] ?? '' }}</p>
            </div>
        @endforeach
    </div>

@elseif($section->type === 'glossary_list' || $section->type === 'complete_glossary')
    <div class="space-y-3.5 my-4">
        @foreach($content['items'] ?? $content['steps'] ?? [] as $item)
            <div class="p-4 rounded-xl border border-gray-200 bg-white shadow-sm">
                <h4 class="font-semibold text-blue-700 text-sm mb-1.5">{{ $item['title'] ?? $item['term'] ?? '' }}</h4>
                <p class="text-gray-600 text-sm leading-relaxed">{{ $item['body'] ?? $item['definition'] ?? '' }}</p>
            </div>
        @endforeach
    </div>

@elseif($section->type === 'steps')
    <div class="space-y-3.5 my-4">
        @foreach($content['items'] ?? $content['steps'] ?? [] as $item)
            <div class="p-4 rounded-xl border border-gray-200 bg-white shadow-sm">
                <h4 class="font-semibold text-gray-900 text-sm mb-1.5">{{ $item['title'] ?? '' }}</h4>
                <p class="text-gray-600 text-sm leading-relaxed">{{ $item['body'] ?? '' }}</p>
            </div>
        @endforeach
    </div>

@elseif($section->type === 'info_box')
    <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl text-amber-900 my-4 text-sm flex gap-3 items-start">
        <span class="text-lg">ℹ️</span>
        <div>
            @if(!empty($content['title']))
                <strong class="block font-semibold mb-0.5">{{ $content['title'] }}</strong>
            @endif
            <span class="leading-relaxed">{{ $content['text'] ?? '' }}</span>
        </div>
    </div>

@elseif($section->type === 'key_insight')
    <div class="border border-blue-200 p-4 rounded-xl text-blue-900 my-4 text-sm flex gap-3 items-start" style="background-color: #f0f7ff; border-left-width: 4px; border-left-color: {{ $content['accent'] ?? '#2457E6' }}">
        <span class="text-lg">💡</span>
        <div>
            @if(!empty($content['title']))
                <strong class="block font-semibold mb-0.5" style="color: {{ $content['accent'] ?? '#2457E6' }}">{{ $content['title'] }}</strong>
            @endif
            <span class="leading-relaxed">{{ $content['text'] ?? '' }}</span>
        </div>
    </div>

@elseif($section->type === 'table')
    <div class="overflow-x-auto my-4 border border-gray-200 rounded-xl shadow-sm bg-white">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    @foreach($content['headers'] ?? [] as $h)
                        <th class="px-4 py-3 text-left font-semibold text-gray-700 uppercase tracking-wider text-xs">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @foreach($content['rows'] ?? [] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@elseif($section->type === 'sentence_visual')
    <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm my-4 text-sm">
        <div class="bg-gray-50 px-4 py-3 border-b border-gray-200 flex justify-between items-center flex-wrap gap-2">
            <span class="font-semibold text-gray-800">{{ $content['title'] ?? 'Sentence Skeleton' }}</span>
            @if(!empty($content['playback_label']))
                <button class="px-3 py-1 text-xs bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm flex items-center gap-1 transition-colors">
                    <span>▶</span> {{ $content['playback_label'] }}
                </button>
            @endif
        </div>
        <div class="p-4 overflow-x-auto">
            <table class="min-w-full text-center border-collapse">
                <tbody>
                    @foreach($content['sentence']['rows'] ?? $content['rows'] ?? [] as $rowIndex => $row)
                        <tr class="{{ $rowIndex > 0 ? 'border-t border-gray-100' : '' }}">
                            @foreach($row as $cellIndex => $cell)
                                <td class="px-3 py-2.5 {{ $cellIndex === 0 ? 'font-semibold text-gray-700 bg-gray-50 text-left rounded' : 'text-gray-600' }}">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@elseif($section->type === 'image' || $section->type === 'transparent_image')
    <div class="my-4 text-center">
        @if(!empty($content['file_url']))
            <img src="{{ url($content['file_url']) }}" alt="{{ $content['alt'] ?? '' }}" class="max-w-full rounded-xl shadow-sm mx-auto {{ $section->type === 'transparent_image' ? 'bg-transparent' : 'bg-white' }}" />
        @endif
        @if(!empty($content['caption']))
            <p class="text-xs text-gray-500 mt-2 italic">{{ $content['caption'] }}</p>
        @endif
    </div>

@elseif($section->type === 'audio' || $section->type === 'cycle_player')
    <div class="my-4 p-3 bg-gray-50 border border-gray-200 rounded-xl flex flex-col gap-2 shadow-sm">
        @if(!empty($content['caption']))
            <span class="text-xs font-semibold text-gray-600">{{ $content['caption'] }}</span>
        @endif
        @if(!empty($content['file_url']))
            <audio controls class="w-full">
                <source src="{{ url($content['file_url']) }}">
            </audio>
        @endif
    </div>

@elseif($section->type === 'button')
    <div class="my-4">
        <a href="{{ $content['action'] ?? '#' }}" class="block text-center px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-sm transition-colors">
            {{ $content['text'] ?? 'Click Here' }}
        </a>
    </div>

@elseif($section->type === 'navigation')
    <div class="flex justify-between items-center my-6 gap-3">
        @if(!empty($content['previous_label']))
            <a href="#" class="px-4 py-2 border border-gray-200 hover:bg-gray-50 text-gray-700 rounded-lg text-sm transition-colors">
                ← {{ $content['previous_label'] }}
            </a>
        @endif
        @if(!empty($content['next_label']))
            <a href="#" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-sm ml-auto transition-colors">
                {{ $content['next_label'] }} →
            </a>
        @endif
    </div>

@elseif($section->type === 'divider')
    <hr class="my-6 border-gray-200" />

@elseif($section->type === 'progress_check')
    <div class="my-4 p-4 border border-green-200 bg-green-50 rounded-xl shadow-sm text-sm">
        <strong class="block text-green-900 font-semibold mb-2.5">Understanding Check</strong>
        <div class="space-y-2 pl-1 mb-3">
            @foreach($content['items'] ?? [] as $item)
                <label class="flex items-start gap-2.5 text-green-900 cursor-pointer">
                    <input type="checkbox" class="mt-0.5 rounded border-green-300 text-green-600 focus:ring-green-400">
                    <span>{{ $item['text'] ?? ($item ?? '') }}</span>
                </label>
            @endforeach
        </div>
        @if(!empty($content['footer']))
            <p class="text-xs text-green-700 italic pl-1 border-t border-green-100 pt-2">{{ $content['footer'] }}</p>
        @endif
    </div>

@endif
