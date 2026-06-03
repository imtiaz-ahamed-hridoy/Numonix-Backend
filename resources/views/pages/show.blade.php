@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto p-4">
    <a href="javascript:history.back()" class="text-gray-500">←</a>
    <h1 class="text-center text-xl font-semibold mt-2">{{ $page->title }}</h1>

    <div class="mt-4">
        @foreach($page->sections as $section)
            @if($section->type === 'intro')
                <div class="mb-6">
                    @if(!empty($page->subtitle))<h2 class="text-sm font-semibold text-gray-700">{{ $page->subtitle }}</h2>@endif
                    @foreach($section->content['paragraphs'] ?? [] as $p)
                        <p class="text-gray-600 mt-3">{{ $p }}</p>
                    @endforeach
                    @if(!empty($section->content['bullets']))
                        <div class="mt-4 bg-blue-50 border border-blue-100 p-4 rounded-lg">
                            <ul class="list-disc list-inside text-gray-700">
                                @foreach($section->content['bullets'] as $b)
                                    <li class="mb-2">{{ $b }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @elseif($section->type === 'glossary_list')
                <div class="mb-6">
                    <div class="mb-3">
                        <input id="glossary-search" placeholder="Search terms" class="w-full p-3 border rounded-lg bg-gray-50" />
                    </div>
                    <div id="glossary-list" class="space-y-3">
                        @foreach($section->content as $item)
                            <div class="p-4 rounded-lg bg-white shadow-sm border">
                                <div class="font-semibold text-sm">{{ $item['term'] }}</div>
                                <div class="text-gray-600 text-sm mt-2">{{ $item['definition'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif($section->type === 'steps')
                <div class="mb-6">
                    @foreach($section->content['steps'] ?? [] as $step)
                        <div class="p-4 mb-3 rounded-lg bg-white shadow-sm border">
                            <div class="font-semibold">{{ $step['title'] }}</div>
                            <div class="text-gray-600 mt-2">{{ $step['body'] }}</div>
                        </div>
                    @endforeach
                </div>
            @elseif($section->type === 'complete_glossary')
                <div class="mb-6">
                    @foreach($section->content['items'] ?? [] as $it)
                        <div class="p-4 mb-3 rounded-lg bg-white shadow-sm border">
                            <div class="text-xs text-gray-500 uppercase">{{ $it['title'] }}</div>
                            <div class="text-gray-700 mt-2">{{ $it['body'] }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>
</div>

<script>
    // basic client-side glossary search
    (function(){
        const input = document.getElementById('glossary-search');
        if(!input) return;
        input.addEventListener('input', ()=>{
            const q = input.value.toLowerCase();
            document.querySelectorAll('#glossary-list > div').forEach(div=>{
                const term = div.querySelector('.font-semibold')?.innerText?.toLowerCase() || '';
                const def = div.querySelector('.text-gray-600')?.innerText?.toLowerCase() || '';
                div.style.display = (term.includes(q) || def.includes(q)) ? '' : 'none';
            });
        });
    })();
</script>

@endsection
