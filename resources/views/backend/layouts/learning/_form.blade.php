@php
    $categoryLabels = [
        'lesson' => 'Lesson',
        'core_theory' => 'Core Theory',
        'advanced_insight' => 'Advanced Insights',
    ];

    $elementLabels = [
        'title' => 'Title',
        'subtitle' => 'Subtitle',
        'section_label' => 'Section Label',
        'text' => 'Paragraph',
        'rich_text' => 'Rich Text',
        'highlight_text' => 'Highlight Text',
        'bullet_list' => 'Bullet List',
        'checklist' => 'Checklist',
        'table' => 'Table / Key Map',
        'info_box' => 'Info Box',
        'key_insight' => 'Key Insight',
        'image' => 'Image',
        'transparent_image' => 'Transparent Image',
        'audio' => 'Audio',
        'cycle_player' => 'Cycle Player',
        'tabs' => 'Tabs',
        'button' => 'Button',
    ];

    $initialPages = $learning
        ? $learning->pages->map(function ($page) {
            return [
                'title' => $page->title,
                'elements' => $page->elements->map(function ($element) {
                    return [
                        'type' => $element->type,
                        'data' => $element->data ?? [],
                        'file_url' => $element->getRawOriginal('file_url'),
                        'public_file_url' => $element->file_url,
                    ];
                })->values(),
            ];
        })->values()
        : [];
@endphp

<div class="row">
    <div class="col-12">
        <form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="learningForm">
            @csrf

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">{{ $formTitle }}</h4>
                    <a href="{{ route('learning.index') }}" class="btn btn-light">Back</a>
                </div>
                <div class="card-body">
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Learning Type *</label>
                            <select name="category" class="form-control" required>
                                @foreach($categoryLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category', $learning?->category ?? 'lesson') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" value="{{ old('title', $learning?->title) }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $learning?->subtitle) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Slug</label>
                            <input type="text" name="slug" class="form-control" value="{{ old('slug', $learning?->slug) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Read Time</label>
                            <input type="text" name="read_time" class="form-control" value="{{ old('read_time', $learning?->read_time) }}" placeholder="15 min read">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sort Order</label>
                            <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $learning?->sort_order) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-control" required>
                                @foreach(['active' => 'Active', 'coming_soon' => 'Coming Soon', 'inactive' => 'Inactive'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $learning?->status ?? 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Published *</label>
                            <select name="is_published" class="form-control" required>
                                <option value="1" @selected((string) old('is_published', $learning?->is_published ?? 1) === '1')>Yes</option>
                                <option value="0" @selected((string) old('is_published', $learning?->is_published ?? 1) === '0')>No</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Thumbnail</label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/*">
                            @if($learning?->thumbnail_image_url)
                                <img src="{{ $learning->thumbnail_image_url }}" alt="Thumbnail" class="mt-2 rounded" style="max-height: 70px;">
                            @endif
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">List Summary</label>
                            <textarea name="summary" class="form-control" rows="3">{{ old('summary', $learning?->summary) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">Pages & Reusable Elements</h4>
                    <button type="button" class="btn btn-primary" id="addPageBtn">Add Page</button>
                </div>
                <div class="card-body">
                    <div id="pagesContainer"></div>
                    <div class="text-muted text-center py-4 d-none" id="emptyBuilderState">
                        Add a page, then add ordered elements like text, boxes, tables, images, audio, and CTA buttons.
                    </div>
                </div>
            </div>

            <div class="text-end mb-5">
                <button type="submit" class="btn btn-success btn-lg">{{ $submitLabel }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const initialPages = @json($initialPages);
    const elementLabels = @json($elementLabels);
    let pageIndex = 0;

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[char];
        });
    }

    function itemsToText(items) {
        if (!Array.isArray(items)) return '';
        return items.map(item => typeof item === 'string' ? item : (item.text || '')).join('\n');
    }

    function tableRowsToText(rows) {
        if (!Array.isArray(rows)) return '';
        return rows.map(row => Array.isArray(row) ? row.join(' | ') : row).join('\n');
    }

    function refreshEmptyState() {
        $('#emptyBuilderState').toggleClass('d-none', $('.page-block').length > 0);
    }

    function addPage(page = {}) {
        const pId = pageIndex++;
        const pageHtml = `
            <div class="border rounded p-3 mb-4 bg-light page-block" data-page-index="${pId}">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Page <span class="page-number">${pId + 1}</span></h5>
                    <button type="button" class="btn btn-sm btn-danger remove-page">Remove Page</button>
                </div>
                <div class="mb-3">
                    <label class="form-label">Page Title</label>
                    <input type="text" name="pages[${pId}][title]" class="form-control" value="${escapeHtml(page.title)}">
                </div>
                <div class="elements-container mb-3" id="elements-container-${pId}"></div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <select class="form-control w-auto element-type-selector" id="element-type-${pId}">
                        ${Object.keys(elementLabels).map(type => `<option value="${type}">${elementLabels[type]}</option>`).join('')}
                    </select>
                    <button type="button" class="btn btn-secondary add-element-btn" data-page-id="${pId}">Add Element</button>
                </div>
            </div>`;

        $('#pagesContainer').append(pageHtml);

        (page.elements || []).forEach(element => addElement(pId, element.type, element));
        refreshEmptyState();
    }

    function commonFields(pId, eId, data) {
        return `
            <div class="row">
                <div class="col-md-4 mb-2">
                    <label class="form-label">Variant</label>
                    <select name="pages[${pId}][elements][${eId}][data][variant]" class="form-control">
                        ${['default', 'soft', 'outlined', 'accent', 'danger', 'success'].map(v => `<option value="${v}" ${data.variant === v ? 'selected' : ''}>${v}</option>`).join('')}
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Accent Color</label>
                    <input type="text" name="pages[${pId}][elements][${eId}][data][accent]" class="form-control" value="${escapeHtml(data.accent)}" placeholder="#0b4f86">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Layout Hint</label>
                    <select name="pages[${pId}][elements][${eId}][data][layout]" class="form-control">
                        ${['full', 'compact', 'top', 'bottom', 'left', 'right', 'center'].map(v => `<option value="${v}" ${data.layout === v ? 'selected' : ''}>${v}</option>`).join('')}
                    </select>
                </div>
            </div>`;
    }

    function elementFields(pId, eId, type, data, element) {
        if (['title', 'subtitle', 'section_label', 'text', 'rich_text', 'highlight_text'].includes(type)) {
            return `
                <label class="form-label">Text</label>
                <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control mb-2" rows="${type === 'text' || type === 'rich_text' ? 4 : 2}">${escapeHtml(data.text)}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (['info_box', 'key_insight'].includes(type)) {
            return `
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label">Box Title</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][title]" class="form-control" value="${escapeHtml(data.title)}">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label">Body</label>
                        <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control" rows="3">${escapeHtml(data.text)}</textarea>
                    </div>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        if (['bullet_list', 'checklist', 'tabs'].includes(type)) {
            return `
                <label class="form-label">Items</label>
                <textarea name="pages[${pId}][elements][${eId}][data][items_text]" class="form-control mb-2" rows="5" placeholder="One item per line">${escapeHtml(itemsToText(data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'table') {
            return `
                <label class="form-label">Headers</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][headers_text]" class="form-control mb-2" value="${escapeHtml((data.headers || []).join(' | '))}" placeholder="Beat | Function | Notes">
                <label class="form-label">Rows</label>
                <textarea name="pages[${pId}][elements][${eId}][data][rows_text]" class="form-control mb-2" rows="5" placeholder="One row per line. Separate cells with |">${escapeHtml(tableRowsToText(data.rows))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (['image', 'transparent_image', 'audio', 'cycle_player'].includes(type)) {
            const accept = ['audio', 'cycle_player'].includes(type) ? 'audio/*' : 'image/*';
            const current = element.public_file_url ? `<div class="mb-2"><a href="${element.public_file_url}" target="_blank">View current file</a></div>` : '';
            return `
                ${current}
                <input type="hidden" name="pages[${pId}][elements][${eId}][existing_file_url]" value="${escapeHtml(element.file_url)}">
                <label class="form-label">File</label>
                <input type="file" name="pages[${pId}][elements][${eId}][file]" class="form-control mb-2" accept="${accept}">
                <label class="form-label">Caption / Label</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][caption]" class="form-control mb-2" value="${escapeHtml(data.caption || data.label)}">
                <label class="form-label">Alt Text</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][alt]" class="form-control mb-2" value="${escapeHtml(data.alt)}">
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'button') {
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Button Text</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][text]" class="form-control" value="${escapeHtml(data.text)}">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label">Action Value</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][action]" class="form-control" value="${escapeHtml(data.action)}" placeholder="next, quiz, /route">
                    </div>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        return commonFields(pId, eId, data);
    }

    function addElement(pId, selectedType = null, element = {}) {
        const type = selectedType || $(`#element-type-${pId}`).val();
        const eId = Date.now() + Math.floor(Math.random() * 1000);
        const data = element.data || {};
        const elementHtml = `
            <div class="border rounded p-3 mb-3 bg-white element-block">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <strong>${elementLabels[type] || type}</strong>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-element">Remove</button>
                </div>
                <input type="hidden" name="pages[${pId}][elements][${eId}][type]" value="${type}">
                ${elementFields(pId, eId, type, data, element)}
            </div>`;

        $(`#elements-container-${pId}`).append(elementHtml);
    }

    $('#addPageBtn').on('click', function () {
        addPage();
    });

    $(document).on('click', '.remove-page', function () {
        $(this).closest('.page-block').remove();
        refreshEmptyState();
    });

    $(document).on('click', '.add-element-btn', function () {
        addElement($(this).data('page-id'));
    });

    $(document).on('click', '.remove-element', function () {
        $(this).closest('.element-block').remove();
    });

    if (initialPages.length) {
        initialPages.forEach(page => addPage(page));
    } else {
        addPage();
    }

    refreshEmptyState();
</script>
@endpush
