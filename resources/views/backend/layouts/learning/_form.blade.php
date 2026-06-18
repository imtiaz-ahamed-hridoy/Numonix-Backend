@php
    $categoryLabels = [
        'lesson'           => 'Lesson',
        'core_theory'      => 'Core Theory',
        'case_study'       => 'Case Study',
        'fnh_architecture' => 'FNH Architecture',
        'advanced_insight' => 'Advanced Insights',
    ];

    $elementLabels = [
        // ── Structure / Layout ───────────────────────────────────────────
        'section_label'    => '🏷️ Section Label',
        'divider'          => '➖ Section Divider',
        // ── Text & Typography ────────────────────────────────────────────
        'title'            => 'H1 Title',
        'subtitle'         => 'H2 Subtitle',
        'text'             => 'Paragraph',
        // ── Lists & Cards ────────────────────────────────────────────────
        'bullet_list'      => 'Bullet List',
        'checklist'        => 'Checklist',
        // ── Callouts ────────────────────────────────────────────────────
        'info_box'         => 'Info Box',
        'key_insight'      => 'Key Insight Box',
        // ── Data ────────────────────────────────────────────────────────
        'table'            => 'Table / Key Map',
        'sentence_visual'  => 'Sentence Visual (Beat Grid)',
        // ── Media ────────────────────────────────────────────────────────
        'image'            => 'Image',
        'transparent_image'=> 'Transparent Image',
        'audio'            => 'Audio',
    ];

    $initialPages = $learning
        ? $learning->pages->map(function ($page) {
            return [
                'title'    => $page->title,
                'elements' => $page->elements->map(function ($el) {
                    return [
                        'type'           => $el->type,
                        'data'           => $el->data ?? [],
                        'file_url'       => $el->getRawOriginal('file_url'),
                        'public_file_url'=> $el->file_url,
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

      {{-- ── Learning Meta Card ─────────────────────────────────────── --}}
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">{{ $formTitle }}</h4>
          <a href="{{ route('learning.index') }}" class="btn btn-outline-secondary">← Back</a>
        </div>
        <div class="card-body">
          @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Learning Type <span class="text-danger">*</span></label>
              <select name="category" class="form-select" required>
                @foreach($categoryLabels as $value => $label)
                  <option value="{{ $value }}" @selected(old('category', $learning?->category ?? 'lesson') === $value)>
                    {{ $label }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
              <input type="text" name="title" class="form-control"
                value="{{ old('title', $learning?->title) }}" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Subtitle</label>
              <input type="text" name="subtitle" class="form-control"
                value="{{ old('subtitle', $learning?->subtitle) }}" placeholder="Short subtitle">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Slug <small class="text-muted fw-normal">(auto-generated if empty)</small></label>
              <input type="text" name="slug" class="form-control"
                value="{{ old('slug', $learning?->slug) }}" placeholder="url-friendly-slug">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Read Time</label>
              <input type="text" name="read_time" class="form-control"
                value="{{ old('read_time', $learning?->read_time) }}" placeholder="15 min read">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Sort Order</label>
              <input type="number" min="0" name="sort_order" class="form-control"
                value="{{ old('sort_order', $learning?->sort_order) }}">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select name="status" class="form-select" required>
                @foreach(['active' => 'Active', 'coming_soon' => 'Coming Soon', 'inactive' => 'Inactive'] as $value => $label)
                  <option value="{{ $value }}" @selected(old('status', $learning?->status ?? 'active') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Published</label>
              <select name="is_published" class="form-select">
                <option value="1" @selected((string)old('is_published', $learning?->is_published ?? 1) === '1')>Yes</option>
                <option value="0" @selected((string)old('is_published', $learning?->is_published ?? 1) === '0')>No</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Is Premium? (Requires Subscription)</label>
              <select name="is_premium" class="form-select">
                <option value="1" @selected((string)old('is_premium', $learning?->is_premium ?? 0) === '1')>Yes (Locked)</option>
                <option value="0" @selected((string)old('is_premium', $learning?->is_premium ?? 0) === '0')>No (Free)</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Thumbnail</label>
              <input type="file" name="thumbnail" class="form-control" accept="image/*">
              @if($learning?->thumbnail_image_url)
                <img src="{{ $learning->thumbnail_image_url }}" alt="Thumbnail" class="mt-2 rounded" style="max-height:70px;">
              @endif
            </div>
            <div class="col-12 mb-3">
              <label class="form-label fw-semibold">Key Takeaways / Summary <small class="text-muted fw-normal">(shown as numbered list on the app's Lesson Summary screen)</small></label>
              <input type="hidden" name="summary" id="summaryHidden" value="{{ old('summary', $learning?->summary) }}">
              <div class="border p-3 bg-light" style="overflow:hidden;">
                <div id="takeawaysList"></div>
                <div id="takeawaysEmpty" class="text-center text-muted py-3 mb-3" style="display:none;">
                  <small>No key takeaways yet. Add your first one below.</small>
                </div>
                <div class="d-flex gap-2 mt-2">
                  <input type="text" class="form-control" id="takeawayInput" placeholder="Type a key takeaway and press Enter or click Add" maxlength="500">
                  <button type="button" class="btn btn-primary flex-shrink-0" id="addTakeawayBtn" style="white-space:nowrap;">+ Add</button>
                </div>
              </div>
              <small class="text-muted mt-1 d-block">Each item becomes a numbered Key Takeaway on the Lesson Summary screen. Click ✕ to remove.</small>
            </div>
          </div>
        </div>
      </div>

      {{-- ── Help Banner ─────────────────────────────────────────────── --}}
      <div class="alert alert-info d-flex align-items-start gap-3 mb-3">
        <span style="font-size:22px;">💡</span>
        <div>
          <strong>How to build pages:</strong>
          Click <strong>Add Page</strong> to create a new page (screen), then select an element type and click
          <strong>Add Element</strong> to add content blocks.
          Use <strong>↑ ↓</strong> to reorder elements, <strong>✕ Remove</strong> to delete them.
          Each page will be presented as a swipeable screen in the app.
        </div>
      </div>

      {{-- ── Pages Builder ───────────────────────────────────────────── --}}
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">📚 Pages &amp; Elements</h4>
          <button type="button" class="btn btn-primary" id="addPageBtn">+ Add Page</button>
        </div>
        <div class="card-body">
          <div id="pagesContainer"></div>
          <div class="text-muted text-center py-5 d-none" id="emptyBuilderState">
            <div style="font-size:48px;">📖</div>
            <p class="mt-2">No pages yet. Click <strong>Add Page</strong> to get started.</p>
          </div>
        </div>
      </div>

      <div class="text-end mb-5">
        <button type="submit" class="btn btn-success btn-lg">💾 {{ $submitLabel }}</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
    const initialPages  = @json($initialPages);
    const elementLabels = @json($elementLabels);
    let pageIndex = 0;
    const tableGrids = {};  // Table grid data store (must be at top for hoisted functions)

    // ─── Helpers ─────────────────────────────────────────────────────────────
    function escapeHtml(v) {
        return String(v || '').replace(/[&<>"']/g, c =>
            ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    }
    function itemsToText(items) {
        if (!Array.isArray(items)) return '';
        return items.map(i => typeof i === 'string' ? i : (i.text || '')).join('\n');
    }
    /* ─── Table Grid Builder Helpers ───────────────────────────────────────── */
    function cellText(cell) {
        if (cell === null || cell === undefined) return '';
        return typeof cell === 'object' ? (cell.text || '') : String(cell);
    }
    function cellProp(cell, prop, fallback) {
        if (typeof cell === 'object' && cell !== null) return cell[prop] || fallback;
        return fallback;
    }
    function parseTableRows(data) {
        // Merge headers (if any) into rows as first row for unified grid
        let rows = [];
        if (Array.isArray(data.headers) && data.headers.length > 0) {
            rows.push(data.headers);
        }
        if (Array.isArray(data.rows)) {
            rows = rows.concat(data.rows);
        }
        if (rows.length === 0) rows = [['', '', '']]; // default 1x3
        return rows;
    }
    function getMaxCols(rows) {
        return rows.reduce((max, r) => Array.isArray(r) ? Math.max(max, r.length) : max, 1);
    }
    function cardsToText(cards) {
        if (!Array.isArray(cards)) return '';
        return cards.map(c => {
            if (typeof c === 'string') return c;
            return [c.title||'', c.body||c.text||''].join(' | ').trim();
        }).join('\n');
    }
    function refreshEmptyState() {
        $('#emptyBuilderState').toggleClass('d-none', $('.page-block').length > 0);
    }

    // ─── Type Badge Colors ────────────────────────────────────────────────────
    const typeColors = {
        section_label:'secondary', divider:'light',
        title:'primary', subtitle:'info', text:'dark',
        bullet_list:'success', checklist:'success',
        info_box:'warning', key_insight:'danger',
        table:'info', sentence_visual:'info',
        image:'primary', transparent_image:'primary', audio:'primary',
    };

    // ─── (Variant / Accent / Layout fields removed) ───────────────────────────
    function commonFields(pId, eId, data) { return ''; }

    // ─── Element-specific fields ──────────────────────────────────────────────
    function elementFields(pId, eId, type, data, element) {

        if (type === 'divider') {
            return `<div class="alert alert-light py-2 text-muted mb-0">➖ Visual horizontal divider — no content required.</div>`;
        }

        if (['title','subtitle','section_label','text'].includes(type)) {
            return `
                <label class="form-label fw-semibold">Text</label>
                <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control mb-2"
                    rows="${['text'].includes(type)?5:2}">${escapeHtml(data.text)}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (['info_box','key_insight'].includes(type)) {
            return `
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-semibold">Box Title</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][title]"
                            class="form-control" value="${escapeHtml(data.title)}" placeholder="Remember, Tip…">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label fw-semibold">Body Text</label>
                        <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control" rows="3">${escapeHtml(data.text)}</textarea>
                    </div>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'bullet_list') {
            return `
                <label class="form-label fw-semibold">Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][items_text]" class="form-control mb-2"
                    rows="6" placeholder="First item&#10;Second item">${escapeHtml(itemsToText(data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'checklist') {
            return `
                <label class="form-label fw-semibold">Checklist Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][items_text]" class="form-control mb-2"
                    rows="6" placeholder="I understand X&#10;I can do Y">${escapeHtml(itemsToText(data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'table') {
            const tableId = `tbl_${pId}_${eId}`;
            const rows = parseTableRows(data);
            const numCols = getMaxCols(rows);
            const numRows = rows.length;
            // Queue data for grid init after DOM insert
            window._pendingTableGrids = window._pendingTableGrids || {};
            window._pendingTableGrids[tableId] = rows;
            return `
                <div class="row mb-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Table Title <small class="text-muted fw-normal">(optional)</small></label>
                        <input type="text" class="form-control tbl-title" data-tbl="${tableId}"
                            value="${escapeHtml(data.title || '')}" placeholder="e.g. The Primary Cycle, Functional View">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Rounded Corners</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input tbl-rounded" type="checkbox" id="r_${tableId}"
                                data-tbl="${tableId}" ${data.rounded ? 'checked' : ''}>
                            <label class="form-check-label" for="r_${tableId}">Enable</label>
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <label class="form-label fw-semibold">Grid Size</label>
                        <div class="d-flex gap-2 justify-content-end align-items-center">
                            <span class="text-muted" style="font-size:12px">Cols</span>
                            <input type="number" min="1" max="20" value="${numCols}" class="form-control form-control-sm tbl-cols" data-tbl="${tableId}" style="width:60px">
                            <span class="text-muted">×</span>
                            <span class="text-muted" style="font-size:12px">Rows</span>
                            <input type="number" min="1" max="50" value="${numRows}" class="form-control form-control-sm tbl-rows" data-tbl="${tableId}" style="width:60px">
                        </div>
                    </div>
                </div>
                <div id="grid_${tableId}" class="table-grid-container mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][table_json]" class="d-none tbl-json" id="json_${tableId}"></textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm tbl-add-row" data-tbl="${tableId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-success btn-sm tbl-add-col" data-tbl="${tableId}">＋ Add Column</button>
                    <button type="button" class="btn btn-outline-danger btn-sm tbl-del-row" data-tbl="${tableId}">− Remove Row</button>
                    <button type="button" class="btn btn-outline-danger btn-sm tbl-del-col" data-tbl="${tableId}">− Remove Column</button>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'sentence_visual') {
            const sentenceRows = data.sentence && Array.isArray(data.sentence.rows)
                ? data.sentence.rows : (data.rows || []);
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Visual Title</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][title]"
                            class="form-control" value="${escapeHtml(data.title)}"
                            placeholder="Two cycles — sequential playback">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Playback Label</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][playback_label]"
                            class="form-control" value="${escapeHtml(data.playback_label)}" placeholder="Play">
                    </div>
                </div>
                <label class="form-label fw-semibold">Grid Rows <small class="text-muted fw-normal">— one row per line, cells with |</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][sentence_rows_text]" class="form-control mb-2"
                    rows="5" placeholder="Label | 1 | 2 | 3 | 4&#10;Function | T | S | D | T">${escapeHtml(tableRowsToText(sentenceRows))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (['image','transparent_image','audio'].includes(type)) {
            const accept  = type === 'audio' ? 'audio/*' : 'image/*';
            const current = element.public_file_url
                ? `<div class="mb-2"><a href="${element.public_file_url}" target="_blank">📎 View current file</a></div>`
                : '';
            return `
                ${current}
                <input type="hidden" name="pages[${pId}][elements][${eId}][existing_file_url]" value="${escapeHtml(element.file_url)}">
                <label class="form-label fw-semibold">Upload File</label>
                <input type="file" name="pages[${pId}][elements][${eId}][file]" class="form-control mb-2" accept="${accept}">
                <label class="form-label fw-semibold">Caption / Label</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][caption]"
                    class="form-control mb-2" value="${escapeHtml(data.caption||data.label)}" placeholder="Optional caption">
                <label class="form-label fw-semibold">Alt Text</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][alt]"
                    class="form-control mb-2" value="${escapeHtml(data.alt)}" placeholder="Accessibility alt text">
                ${commonFields(pId, eId, data)}`;
        }


        return commonFields(pId, eId, data);
    }

    // ─── Add Element ──────────────────────────────────────────────────────────
    function addElement(pId, selectedType = null, element = {}) {
        const type       = selectedType || $(`#element-type-${pId}`).val();
        const eId        = Date.now() + Math.floor(Math.random() * 1000);
        const data       = element.data || {};
        const badgeColor = typeColors[type] || 'secondary';

        const elementHtml = `
            <div class="border p-3 mb-3 bg-white element-block shadow-sm">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted" style="font-size:16px;cursor:default;">&#9776;</span>
                        <span class="badge bg-${badgeColor}" style="font-size:10px;letter-spacing:.8px;text-transform:uppercase;">
                            ${elementLabels[type] || type}
                        </span>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary move-element-up"   title="Move Up">↑</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary move-element-down" title="Move Down">↓</button>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-element">✕ Remove</button>
                    </div>
                </div>
                <input type="hidden" name="pages[${pId}][elements][${eId}][type]" value="${type}">
                ${elementFields(pId, eId, type, data, element)}
            </div>`;

        $(`#elements-container-${pId}`).append(elementHtml);

        // Initialize table grid if this element is a table
        if (window._pendingTableGrids) {
            Object.entries(window._pendingTableGrids).forEach(([tableId, rows]) => {
                if (document.getElementById(`grid_${tableId}`)) {
                    initTableGrid(tableId, rows);
                    delete window._pendingTableGrids[tableId];
                }
            });
        }
    }

    // ─── Add Page ─────────────────────────────────────────────────────────────
    function addPage(page = {}) {
        const pId = pageIndex++;

        const pageHtml = `
            <div class="border p-3 mb-4 bg-light page-block" data-page-index="${pId}">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">📄 Page <span class="page-number">${pId + 1}</span></h5>
                    <button type="button" class="btn btn-sm btn-danger remove-page">✕ Remove Page</button>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Page Title <small class="text-muted fw-normal">(optional)</small></label>
                    <input type="text" name="pages[${pId}][title]" class="form-control"
                        value="${escapeHtml(page.title)}" placeholder="e.g. The Three Families">
                </div>
                <div class="elements-container mb-3" id="elements-container-${pId}"></div>
                <div class="d-flex flex-wrap gap-2 align-items-center border-top pt-3">
                    <select class="form-select w-auto" id="element-type-${pId}">
                        ${Object.keys(elementLabels).map(t =>
                            `<option value="${t}">${elementLabels[t]}</option>`).join('')}
                    </select>
                    <button type="button" class="btn btn-secondary add-element-btn" data-page-id="${pId}">+ Add Element</button>
                </div>
            </div>`;

        $('#pagesContainer').append(pageHtml);
        (page.elements || []).forEach(el => addElement(pId, el.type, el));
        refreshEmptyState();
    }

    // ─── Event Handlers ───────────────────────────────────────────────────────
    $('#addPageBtn').on('click', function () { addPage(); });

    $(document).on('click', '.remove-page', function () {
        $(this).closest('.page-block').remove();
        // Renumber page headings
        $('.page-block .page-number').each((i, el) => $(el).text(i + 1));
        refreshEmptyState();
    });

    $(document).on('click', '.add-element-btn', function () {
        addElement($(this).data('page-id'));
    });

    $(document).on('click', '.remove-element', function () {
        $(this).closest('.element-block').remove();
    });

    $(document).on('click', '.move-element-up', function () {
        const $el   = $(this).closest('.element-block');
        const $prev = $el.prev('.element-block');
        if ($prev.length) $el.insertBefore($prev);
    });

    $(document).on('click', '.move-element-down', function () {
        const $el   = $(this).closest('.element-block');
        const $next = $el.next('.element-block');
        if ($next.length) $el.insertAfter($next);
    });

    // ─── Boot ─────────────────────────────────────────────────────────────────
    if (initialPages.length) {
        initialPages.forEach(page => addPage(page));
    } else {
        addPage(); // start with one empty page
    }
    refreshEmptyState();

    // Initialize any pending table grids (queued during elementFields for 'table' type)
    if (window._pendingTableGrids) {
        Object.entries(window._pendingTableGrids).forEach(([tableId, rows]) => {
            initTableGrid(tableId, rows);
        });
        delete window._pendingTableGrids;
    }

    // ─── Key Takeaways List Builder ──────────────────────────────────────────
    (function() {
        const SEPARATOR = '|';
        const $list    = $('#takeawaysList');
        const $empty   = $('#takeawaysEmpty');
        const $input   = $('#takeawayInput');
        const $hidden  = $('#summaryHidden');
        const $addBtn  = $('#addTakeawayBtn');

        function refreshEmpty() {
            const hasItems = $list.children('.takeaway-item').length > 0;
            $empty.toggle(!hasItems);
            $list.toggle(hasItems);
        }

        function renumber() {
            $list.find('.takeaway-num').each(function(i) {
                $(this).text(i + 1);
            });
        }

        function syncHidden() {
            const items = [];
            $list.find('.takeaway-text').each(function() {
                items.push($(this).text().trim());
            });
            $hidden.val(items.join(SEPARATOR));
            refreshEmpty();
        }

        function addItem(text) {
            text = text.trim();
            if (!text) return;
            const num = $list.children('.takeaway-item').length + 1;
            const html = `
                <div class="takeaway-item bg-white border p-2 mb-2" style="display:flex;align-items:flex-start;gap:8px;overflow:hidden;">
                    <span class="takeaway-num flex-shrink-0 text-white bg-primary text-center" style="width:24px;height:24px;line-height:24px;font-size:11px;font-weight:600;margin-top:2px;">${num}</span>
                    <span class="takeaway-text" style="flex:1;min-width:0;word-wrap:break-word;overflow-wrap:anywhere;word-break:break-word;line-height:1.5;font-size:14px;">${escapeHtml(text)}</span>
                    <button type="button" class="remove-takeaway flex-shrink-0" title="Remove" style="background:none;border:1px solid #dc3545;color:#dc3545;border-radius:4px;width:24px;height:24px;line-height:22px;font-size:12px;cursor:pointer;padding:0;margin-top:2px;text-align:center;">&times;</button>
                </div>`;
            $list.append(html);
            syncHidden();
        }

        // Load existing items (pipe-separated OR newline-separated for backward compat)
        const existing = ($hidden.val() || '').trim();
        if (existing) {
            const items = existing.includes(SEPARATOR)
                ? existing.split(SEPARATOR)
                : existing.split(/\r?\n/);
            items.forEach(item => {
                if (item.trim()) addItem(item.trim());
            });
        }
        refreshEmpty();

        // Add button
        $addBtn.on('click', function() {
            addItem($input.val());
            $input.val('').focus();
        });

        // Enter key
        $input.on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addItem($input.val());
                $input.val('').focus();
            }
        });

        // Remove item
        $(document).on('click', '.remove-takeaway', function() {
            $(this).closest('.takeaway-item').remove();
            renumber();
            syncHidden();
        });
    })();
    /* ═══════════════════════════════════════════════════════════════════════
     * TABLE GRID BUILDER — Visual spreadsheet-like editor
     * ═══════════════════════════════════════════════════════════════════════ */

    // CSS for the grid
    $('<style>').html(`
        .page-block { overflow:hidden; }
        .element-block { min-width:0; overflow:clip; }
        .table-grid-container {
            overflow-x:auto; max-width:100%; padding:4px 0;
            -webkit-overflow-scrolling:touch;
            scrollbar-width:thin; scrollbar-color:#adb5bd transparent;
        }
        .table-grid-container::-webkit-scrollbar { height:6px; }
        .table-grid-container::-webkit-scrollbar-thumb { background:#adb5bd; border-radius:3px; }
        .table-grid-container::-webkit-scrollbar-track { background:transparent; }
        .tbl-grid { border-collapse:collapse; width:max-content; }
        .tbl-grid th, .tbl-grid td { padding:2px; vertical-align:middle; white-space:nowrap; }
        .tbl-grid .cell-wrap {
            border:1px solid #dee2e6; border-radius:4px; padding:3px 5px;
            display:flex; align-items:center; gap:3px; background:#fff;
            min-width:90px; transition: box-shadow .15s;
        }
        .tbl-grid .cell-wrap:focus-within { box-shadow:0 0 0 2px rgba(36,87,230,.2); border-color:#2457E6; }
        .tbl-grid .cell-text {
            border:none; outline:none; flex:1; min-width:40px; width:70px;
            font-size:12px; background:transparent; padding:2px 0;
        }
        .tbl-grid .cell-color-input { position:absolute; opacity:0; width:14px; height:14px; cursor:pointer; top:0; left:0; }
        .tbl-grid .cell-bg-btn {
            width:14px; height:14px; border-radius:2px; border:1.5px solid #ccc;
            cursor:pointer; padding:0; flex-shrink:0; position:relative; background:transparent;
        }
        .tbl-grid .cell-bg-btn:hover { border-color:#666; }
        .tbl-grid .cell-bold-btn {
            width:18px; height:18px; border:1px solid #ccc; border-radius:3px;
            font-weight:900; font-size:10px; cursor:pointer; display:flex;
            align-items:center; justify-content:center; flex-shrink:0;
            background:#fff; color:#999; line-height:1;
        }
        .tbl-grid .cell-bold-btn.active { background:#2457E6; color:#fff; border-color:#2457E6; }
        .tbl-grid .col-head { text-align:center; font-size:9px; color:#aaa; padding:1px 3px; font-weight:600; white-space:nowrap; }
        .tbl-grid .row-head { text-align:center; font-size:9px; color:#aaa; padding:1px 4px; font-weight:600; vertical-align:middle; width:24px; }
    `).appendTo('head');




    function initTableGrid(tableId, rows) {
        const numCols = getMaxCols(rows);
        const numRows = rows.length;
        // Normalise all cells to objects
        const grid = rows.map(row => {
            const r = Array.isArray(row) ? row : [row];
            const out = [];
            for (let c = 0; c < numCols; c++) {
                const cell = r[c];
                if (typeof cell === 'object' && cell !== null) {
                    out.push({ text: cell.text || '', bg_color: cell.bg_color || '', bold: !!cell.bold });
                } else {
                    out.push({ text: cell != null ? String(cell) : '', bg_color: '', bold: false });
                }
            }
            return out;
        });
        tableGrids[tableId] = grid;
        renderTableGrid(tableId);
    }

    function renderTableGrid(tableId) {
        const grid = tableGrids[tableId];
        if (!grid || !grid.length) return;
        const numRows = grid.length;
        const numCols = grid[0].length;

        let html = '<table class="tbl-grid"><thead><tr><th></th>';
        for (let c = 0; c < numCols; c++) {
            html += `<th class="col-head">C${c+1}</th>`;
        }
        html += '</tr></thead><tbody>';

        for (let r = 0; r < numRows; r++) {
            html += `<tr><td class="row-head">R${r+1}</td>`;
            for (let c = 0; c < numCols; c++) {
                const cell = grid[r][c];
                const bgStyle = cell.bg_color ? `background:${cell.bg_color}; border-color:${cell.bg_color}` : '';
                const boldClass = cell.bold ? ' active' : '';
                const wrapBg = cell.bg_color ? `background:${cell.bg_color}20` : '';
                html += `<td>
                    <div class="cell-wrap" style="${wrapBg}">
                        <input type="text" class="cell-text" data-tbl="${tableId}" data-r="${r}" data-c="${c}"
                            value="${escapeHtml(cell.text)}" placeholder="..." style="${cell.bold ? 'font-weight:700' : ''}">
                        <span class="cell-bg-btn" title="Cell background" style="${bgStyle}">
                            <input type="color" class="cell-color-input" data-tbl="${tableId}" data-r="${r}" data-c="${c}" data-prop="bg_color"
                                value="${cell.bg_color || '#ffffff'}">
                        </span>
                        <span class="cell-bold-btn${boldClass}" title="Bold" data-tbl="${tableId}" data-r="${r}" data-c="${c}">B</span>
                    </div>
                </td>`;
            }
            html += '</tr>';
        }
        html += '</tbody></table>';
        $(`#grid_${tableId}`).html(html);
        serializeTableGrid(tableId);
    }

    function serializeTableGrid(tableId) {
        const grid = tableGrids[tableId];
        if (!grid) return;
        const title = $(`.tbl-title[data-tbl="${tableId}"]`).val() || '';
        const rounded = $(`.tbl-rounded[data-tbl="${tableId}"]`).is(':checked');
        const rows = grid.map(row => row.map(cell => {
            // If cell has no styling, return plain string
            if (!cell.bg_color && !cell.bold) return cell.text;
            const obj = { text: cell.text };
            if (cell.bg_color) obj.bg_color = cell.bg_color;
            if (cell.bold) obj.bold = true;
            return obj;
        }));
        const payload = { rows };
        if (title) payload.title = title;
        if (rounded) payload.rounded = true;
        $(`#json_${tableId}`).val(JSON.stringify(payload));
    }

    function resizeGrid(tableId, newCols, newRows) {
        const grid = tableGrids[tableId] || [[]];
        const result = [];
        for (let r = 0; r < newRows; r++) {
            const row = [];
            for (let c = 0; c < newCols; c++) {
                if (grid[r] && grid[r][c]) {
                    row.push({...grid[r][c]});
                } else {
                    row.push({ text: '', bg_color: '', bold: false });
                }
            }
            result.push(row);
        }
        tableGrids[tableId] = result;
        renderTableGrid(tableId);
    }

    // ─── Event Delegation for Table Grid ───────────────────────────────────
    // Cell text change
    $(document).on('input', '.cell-text', function() {
        const t = $(this).data('tbl'), r = $(this).data('r'), c = $(this).data('c');
        if (tableGrids[t]) { tableGrids[t][r][c].text = $(this).val(); serializeTableGrid(t); }
    });
    // Background color picker change
    $(document).on('input', '.cell-color-input', function() {
        const t = $(this).data('tbl'), r = $(this).data('r'), c = $(this).data('c');
        const val = $(this).val();
        if (tableGrids[t]) {
            tableGrids[t][r][c].bg_color = val;
            $(this).parent().css({background: val, borderColor: val});
            $(this).closest('.cell-wrap').css('background', val + '20');
            serializeTableGrid(t);
        }
    });
    // Double-click background to clear it
    $(document).on('dblclick', '.cell-bg-btn', function(e) {
        e.preventDefault();
        const $input = $(this).find('.cell-color-input');
        const t = $input.data('tbl'), r = $input.data('r'), c = $input.data('c');
        if (tableGrids[t]) {
            tableGrids[t][r][c].bg_color = '';
            $(this).css({background: 'transparent', borderColor: '#ccc'});
            $(this).closest('.cell-wrap').css('background', '');
            serializeTableGrid(t);
        }
    });
    // Bold toggle
    $(document).on('click', '.cell-bold-btn', function() {
        const t = $(this).data('tbl'), r = $(this).data('r'), c = $(this).data('c');
        if (tableGrids[t]) {
            tableGrids[t][r][c].bold = !tableGrids[t][r][c].bold;
            $(this).toggleClass('active');
            $(this).closest('.cell-wrap').find('.cell-text').css('font-weight', tableGrids[t][r][c].bold ? 700 : '');
            serializeTableGrid(t);
        }
    });
    // Title / Rounded change
    $(document).on('input change', '.tbl-title, .tbl-rounded', function() {
        serializeTableGrid($(this).data('tbl'));
    });
    // Grid size change
    $(document).on('change', '.tbl-cols, .tbl-rows', function() {
        const t = $(this).data('tbl');
        const cols = parseInt($(`.tbl-cols[data-tbl="${t}"]`).val()) || 1;
        const rows = parseInt($(`.tbl-rows[data-tbl="${t}"]`).val()) || 1;
        resizeGrid(t, cols, rows);
    });
    // Add/Remove row/col buttons
    $(document).on('click', '.tbl-add-row', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g) return;
        const cols = g[0]?.length || 3;
        g.push(Array.from({length: cols}, () => ({text:'',color:'',bg_color:'',bold:false})));
        $(`.tbl-rows[data-tbl="${t}"]`).val(g.length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-add-col', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g) return;
        g.forEach(row => row.push({text:'',color:'',bg_color:'',bold:false}));
        $(`.tbl-cols[data-tbl="${t}"]`).val(g[0].length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-del-row', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g || g.length <= 1) return;
        g.pop();
        $(`.tbl-rows[data-tbl="${t}"]`).val(g.length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-del-col', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g || g[0].length <= 1) return;
        g.forEach(row => row.pop());
        $(`.tbl-cols[data-tbl="${t}"]`).val(g[0].length);
        renderTableGrid(t);
    });

    // ─── Focus Scroll Fix: scroll table container instead of page ──────────
    $(document).on('focus', '.tbl-grid input, .tbl-grid .cell-bold-btn', function() {
        const $container = $(this).closest('.table-grid-container');
        if (!$container.length) return;
        const el = $(this).closest('td')[0] || this;
        const containerRect = $container[0].getBoundingClientRect();
        const elRect = el.getBoundingClientRect();
        // If element is to the right of the visible area, scroll right
        if (elRect.right > containerRect.right) {
            $container[0].scrollLeft += (elRect.right - containerRect.right + 20);
        }
        // If element is to the left of the visible area, scroll left
        if (elRect.left < containerRect.left) {
            $container[0].scrollLeft -= (containerRect.left - elRect.left + 20);
        }
    });
    /* ─── Init table grids after element is added to DOM ─────────────────── */
    function initPendingTableGrids() {
        const pending = window._pendingTableGrids || {};
        Object.keys(pending).forEach(function(tableId) {
            if ($(`#grid_${tableId}`).length && !tableGrids[tableId]) {
                initTableGrid(tableId, pending[tableId]);
                delete pending[tableId];
            }
        });
    }

    // Hook into addElement: after DOM insert, init any table grids
    const _origAddElement = addElement;
    window.addElement = function() {
        _origAddElement.apply(this, arguments);
        setTimeout(initPendingTableGrids, 10);
    };
    // Also re-assign the local reference
    // (the addPage function uses the global addElement which we just wrapped)

    // Init any grids from existing pages loaded on edit
    setTimeout(initPendingTableGrids, 100);

</script>
@endpush
