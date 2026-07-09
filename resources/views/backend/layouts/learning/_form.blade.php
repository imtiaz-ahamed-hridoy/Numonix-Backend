@php
    $categoryLabels = [
        'lesson'           => 'Lesson',
        'core_theory'      => 'Core Theory',
        'case_study'       => 'Case Study',
        'fnh_architecture' => 'FNH Architecture',
        'advanced_insight' => 'Advanced Insights',
    ];

    // Standard element labels (lesson, core_theory, advanced_insight)
    $standardElementLabels = [
        // ── Structure / Layout ───────────────────────────────────────────
        'section_label'    => '🏷️ Section Label',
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

    // FNH Architecture & Case Study element labels (fnh_architecture, case_study)
    $fnhElementLabels = [
        'what_fnh_reveals'          => '🟣 What FNH Reveals',
        'template_form_table'       => '📊 Template / T Form / T# Form Table',
        'defining_behaviours_card'  => '📋 Defining Behaviours Card',
        'movement_quality_table'    => '📊 Movement / Emotional Quality Table',
        'centre_character_table'    => '📊 Centre / Character / Home Table',
        'functional_flow'           => '🔗 Functional Flow Chain',

        'section_heading'           => '📌 Section Heading',
        'exploring_section'         => '🔍 Exploring Section (with Formulas)',
        'centre_identity_card'      => '🎯 Centre Identity Card(s)',
        'form_identity_card'        => '🎵 Form Identity Card(s)',
    ];

    // Shared standard labels that are also available in FNH/Case Study categories
    // Must match LearningPageElement::FNH_SHARED_STANDARD_TYPES
    $sharedStandardElementLabels = array_intersect_key($standardElementLabels, array_flip([
        'title',
        'text',
        'table',
        'info_box',
        'key_insight',
        'image',
        'transparent_image',
    ]));

    // Combined labels for JS
    $elementLabels = array_merge($standardElementLabels, $fnhElementLabels);

    // FNH categories for JS filtering
    $fnhCategories = ['fnh_architecture', 'case_study'];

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
              <select name="category" id="category" class="form-select" required>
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
            <div class="col-md-4 mb-3" id="groupField">
              <label class="form-label fw-semibold">Group <small class="text-muted fw-normal">(for Case Study / FNH)</small></label>
              <select name="group_id" class="form-select" id="groupSelect">
                <option value="">— None —</option>
                @foreach($groups as $group)
                  <option value="{{ $group->id }}" data-category="{{ $group->category }}" @selected(old('group_id', $learning?->group_id) == $group->id)>
                    {{ $group->label }} ({{ ucwords(str_replace('_', ' ', $group->category)) }}){{ $group->is_premium ? ' 🔒' : '' }}
                  </option>
                @endforeach
              </select>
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
              <label class="form-label fw-semibold">Is Premium?</label>
              <select name="is_premium" class="form-select">
                <option value="0" @selected((string)old('is_premium', $learning?->is_premium ?? 0) === '0')>No (Tier 1)</option>
                <option value="1" @selected((string)old('is_premium', $learning?->is_premium ?? 0) === '1')>Yes (Premium)</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label fw-semibold">Guest Access Override</label>
              <select name="guest_access_override" class="form-select">
                <option value="null" @selected(old('guest_access_override', $learning ? var_export($learning->is_guest_accessible, true) : 'null') === 'NULL')>🟢 Use Category Rule (Default)</option>
                <option value="true" @selected(old('guest_access_override', $learning ? var_export($learning->is_guest_accessible, true) : 'null') === 'true')>🔵 Force Unlocked (Accessible to Guests)</option>
                <option value="false" @selected(old('guest_access_override', $learning ? var_export($learning->is_guest_accessible, true) : 'null') === 'false')>🔴 Force Locked (Restrict Guests)</option>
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
    const allElementLabels = @json($elementLabels);
    const standardElementLabels = @json($standardElementLabels);
    const fnhElementLabels = @json($fnhElementLabels);
    const sharedStandardElementLabels = @json($sharedStandardElementLabels);
    const fnhCategories = @json($fnhCategories);
    let elementLabels = allElementLabels; // Will be swapped based on category
    let pageIndex = 0;
    const tableGrids = {};  // Table grid data store (must be at top for hoisted functions)
    const tableRowColors = {};  // tableId -> array of color strings (one per row)
    const tableColColors = {};  // tableId -> array of color strings (one per col)
    const beatGrids = {};       // Beat grid data store for sentence_visual
    const FUNC_COLORS = { T: '#2457E6', S: '#16A34A', D: '#DC2626' };

    // ─── FNH Data Stores ─────────────────────────────────────────────────────
    const fnhData = {};  // Stores builder data keyed by gridId

    // ─── Category-based Element Type Filtering ──────────────────────────────
    function getCurrentCategory() {
        return $('#category').val() || '';
    }
    function getActiveLabels() {
        const cat = getCurrentCategory();
        if (fnhCategories.includes(cat)) {
            // Merge shared standard labels into FNH labels so both appear in the dropdown
            let labels = {...fnhElementLabels, ...sharedStandardElementLabels};
            if (cat === 'case_study') {
                labels['audio'] = standardElementLabels['audio'];
            }
            return labels;
        }
        return standardElementLabels;
    }
    function refreshElementTypeDropdowns() {
        const labels = getActiveLabels();
        elementLabels = labels;
        $('select[id^="element-type-"]').each(function() {
            const $sel = $(this);
            const curVal = $sel.val();
            $sel.empty();
            Object.keys(labels).forEach(t => {
                $sel.append(`<option value="${t}">${labels[t]}</option>`);
            });
            if (labels[curVal]) $sel.val(curVal);
        });
    }
    /**
     * Filter the group dropdown to only show groups matching the selected category.
     */
    function filterGroupsByCategory() {
        const cat = $('#category').val();
        const $select = $('#groupSelect');
        const currentVal = $select.val();

        // Show/hide options based on data-category
        $select.find('option').each(function() {
            const $opt = $(this);
            const optCat = $opt.data('category');
            // The "— None —" option has no data-category so it should always show
            if (!optCat) {
                $opt.show();
                return;
            }
            if (cat === 'case_study' || cat === 'fnh_architecture') {
                $opt.toggle(optCat === cat);
            } else {
                // For non-grouped categories, hide all group options
                $opt.hide();
            }
        });

        // If the currently selected value doesn't match the new category, reset
        const selectedOption = $select.find('option:selected');
        const selectedCat = selectedOption.data('category');
        if (selectedCat && selectedCat !== cat) {
            $select.val('');
        }
    }

    $(document).on('change', '#category', function() {
        refreshElementTypeDropdowns();
        filterGroupsByCategory();
        // Show/hide group field based on category
        const val = $('#category').val();
        if (val === 'case_study' || val === 'fnh_architecture') {
            $('#groupField').show();
        } else {
            $('#groupField').hide();
        }
    });

    // Initial state: show group field and filter groups
    $(function() {
        const val = $('#category').val();
        filterGroupsByCategory();
        if (val === 'case_study' || val === 'fnh_architecture') {
            $('#groupField').show();
        } else {
            $('#groupField').hide();
        }
    });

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
    function tableRowsToText(rows) {
        if (!Array.isArray(rows)) return '';
        return rows.map(row => {
            if (Array.isArray(row)) return row.join(' | ');
            if (typeof row === 'string') return row;
            return '';
        }).join('\n');
    }

    // ─── Type Badge Colors ────────────────────────────────────────────────────
    const typeColors = {
        section_label:'secondary',
        title:'primary', subtitle:'info', text:'dark',
        bullet_list:'success', checklist:'success',
        info_box:'warning', key_insight:'danger',
        table:'info', sentence_visual:'info',
        image:'primary', transparent_image:'primary', audio:'primary',
        // FNH types
        what_fnh_reveals:'primary', template_form_table:'info',
        defining_behaviours_card:'success', movement_quality_table:'info',
        centre_character_table:'info', functional_flow:'warning',
        section_heading:'primary',
        exploring_section:'success', centre_identity_card:'danger',
        form_identity_card:'danger',
    };

    // ─── (Variant / Accent / Layout fields removed) ───────────────────────────
    function commonFields(pId, eId, data) { return ''; }

    // ─── Element-specific fields ──────────────────────────────────────────────
    function elementFields(pId, eId, type, data, element) {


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
            window._pendingTableGrids[tableId] = { rows: rows, data: data };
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
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-success btn-sm tbl-add-row" data-tbl="${tableId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-success btn-sm tbl-add-col" data-tbl="${tableId}">＋ Add Column</button>
                    <button type="button" class="btn btn-outline-danger btn-sm tbl-del-row" data-tbl="${tableId}">− Remove Row</button>
                    <button type="button" class="btn btn-outline-danger btn-sm tbl-del-col" data-tbl="${tableId}">− Remove Column</button>
                </div>
                <small class="text-muted mt-2 d-block">🎨 <strong>Tip:</strong> Click the color swatch next to <strong>R1, R2…</strong> to color an entire row, or the swatch below <strong>C1, C2…</strong> to color an entire column. Double-click any swatch to clear its color.</small>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'sentence_visual') {
            const gridId = `bg_${pId}_${eId}`;
            window._pendingBeatGrids = window._pendingBeatGrids || {};
            window._pendingBeatGrids[gridId] = data;
            const audioLink = element.public_file_url
                ? `<div class="mt-1"><a href="${element.public_file_url}" target="_blank">🔊 Current audio</a></div>` : '';
            return `
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Example Title <small class="text-muted fw-normal">(optional)</small></label>
                        <input type="text" class="form-control bg-example-title" data-bg="${gridId}"
                            value="${escapeHtml(data.example_title || '')}" placeholder="Example 2 -- T# reframed as T">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Example Description <small class="text-muted fw-normal">(optional)</small></label>
                        <textarea class="form-control bg-example-desc" data-bg="${gridId}" rows="1"
                            placeholder="The same T# chord is reframed as natural...">${escapeHtml(data.example_description || '')}</textarea>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Visual Title</label>
                        <input type="text" class="form-control bg-title" data-bg="${gridId}"
                            value="${escapeHtml(data.title || '')}" placeholder="EXTENDED CYCLE · 16 BEATS">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Play</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input bg-tap-play" type="checkbox" id="tp_${gridId}"
                                data-bg="${gridId}" ${(data.tap_to_play || data.playback_label) ? 'checked' : ''}>
                            <label class="form-check-label" for="tp_${gridId}">Enable</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Show Root</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input bg-show-root" type="checkbox" id="sr_${gridId}"
                                data-bg="${gridId}" ${data.show_root_toggle ? 'checked' : ''}>
                            <label class="form-check-label" for="sr_${gridId}">Enable</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Reframe Labels</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input bg-reframe-labels" type="checkbox" id="rl_${gridId}"
                                data-bg="${gridId}" ${data.show_reframe_labels !== false ? 'checked' : ''}>
                            <label class="form-check-label" for="rl_${gridId}">Enable</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Colour Notes</label>
                        <div class="form-check form-switch mt-1">
                            <input class="form-check-input bg-colour-notes" type="checkbox" id="cn_${gridId}"
                                data-bg="${gridId}" ${data.colour_notes ? 'checked' : ''}>
                            <label class="form-check-label" for="cn_${gridId}">Enable</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Playback Label</label>
                        <input type="text" class="form-control bg-playback" data-bg="${gridId}"
                            value="${escapeHtml(data.playback_label || '')}" placeholder="Play">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Audio File</label>
                        <input type="file" name="pages[${pId}][elements][${eId}][file]" class="form-control" accept="audio/*">
                        ${audioLink}
                        <input type="hidden" name="pages[${pId}][elements][${eId}][existing_file_url]" value="${escapeHtml(element.file_url || '')}">
                    </div>
                </div>
                <label class="form-label fw-semibold mb-1">Beat Grid Rows</label>
                <div id="bgwrap_${gridId}" class="beat-grid-scroll mb-2">
                    <div id="grid_${gridId}"></div>
                </div>
                <textarea name="pages[${pId}][elements][${eId}][data][sentence_json]" class="d-none" id="json_${gridId}"></textarea>
                <div class="d-flex gap-2 flex-wrap mt-1">
                    <button type="button" class="btn btn-outline-success btn-sm bg-add-row" data-bg="${gridId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-primary btn-sm bg-add-held-row" data-bg="${gridId}">+ Add Held Row</button>
                </div>
                <small class="text-muted mt-2 d-block">🎵 <strong>Tip:</strong> Each beat can be <strong>Chord</strong>, <strong>Empty</strong> (–), or <strong>Pair</strong> (Chord › Chord). <strong>Span</strong> = number of beat positions this chord holds (e.g. 4 = "held chord"). <strong>BG tint</strong> = the coloured swatch sets the cell background (green for S♯, red for D). <strong>Root</strong> = text shown below the chord when "Show Root" is active (e.g. <em>1 = A♯</em>). Row title is optional — leave blank and it won't appear in the app.</small>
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


        // ═══════════════════════════════════════════════════════════════════
        // FNH Architecture & Case Study element fields
        // ═══════════════════════════════════════════════════════════════════

        // ── what_fnh_reveals: Purple callout box ──
        if (type === 'what_fnh_reveals') {
            return `
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-semibold">Label Text</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][label]"
                            class="form-control" value="${escapeHtml(data.label || 'WHAT FNH REVEALS')}" placeholder="WHAT FNH REVEALS">
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="form-label fw-semibold">Label Color</label>
                        <input type="color" name="pages[${pId}][elements][${eId}][data][label_color]"
                            class="form-control form-control-color" value="${data.label_color || '#7C3AED'}">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Body Text</label>
                        <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control" rows="4"
                            placeholder="The chord's function in context is...">${escapeHtml(data.text)}</textarea>
                    </div>
                </div>`;
        }

        // ── template_form_table: TEMPLATE / T FORM / T# FORM table ──
        if (type === 'template_form_table') {
            const gridId = `tft_${pId}_${eId}`;
            const existing = data.rows ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'template_form_table', data: data };
            return `
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">T Form Color</label>
                        <input type="color" class="form-control form-control-color fnh-tft-t-color" data-grid="${gridId}"
                            value="${data.t_form_color || '#2457E6'}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">T# Form Color</label>
                        <input type="color" class="form-control form-control-color fnh-tft-ts-color" data-grid="${gridId}"
                            value="${data.t_sharp_form_color || '#E97B00'}">
                    </div>
                </div>
                <div id="grid_${gridId}" class="fnh-tft-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][template_form_table_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-tft-add-row" data-grid="${gridId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-tft-del-row" data-grid="${gridId}">− Remove Row</button>
                </div>
                <small class="text-muted mt-1 d-block">Each row: 🎨 Template Color → Template Name | 🎨 T Form Color → T Form formula | 🎨 T# Form Color → T# Form formula. Click color swatch to set cell background. Double-click to clear.</small>`;
        }

        // ── defining_behaviours_card: Behaviours with bullets ──
        if (type === 'defining_behaviours_card') {
            const bulletsText = Array.isArray(data.bullets) ? data.bullets.join('\n') : '';
            return `
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="form-label fw-semibold">Number</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][number]"
                            class="form-control" value="${escapeHtml(data.number)}" placeholder="6.3">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-semibold">Title</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][title]"
                            class="form-control" value="${escapeHtml(data.title)}" placeholder="Tension Climb">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Section Label</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][section_label]"
                            class="form-control" value="${escapeHtml(data.section_label || 'DEFINING BEHAVIOURS')}">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Bullet Points <small class="text-muted fw-normal">— one per line</small></label>
                    <textarea name="pages[${pId}][elements][${eId}][data][bullets_text]" class="form-control" rows="5"
                        placeholder="Primary movements: EXPANSION, PRESSURE...">${escapeHtml(bulletsText)}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <label class="form-label fw-semibold">Best For Label</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][best_for_label]"
                            class="form-control" value="${escapeHtml((data.best_for||{}).label || 'Best for:')}">
                    </div>
                    <div class="col-md-9 mb-2">
                        <label class="form-label fw-semibold">Best For Text</label>
                        <textarea name="pages[${pId}][elements][${eId}][data][best_for_text]" class="form-control" rows="2"
                            placeholder="Pre-choruses. Cinematic builds...">${escapeHtml((data.best_for||{}).text)}</textarea>
                    </div>
                </div>`;
        }

        // ── movement_quality_table: MOVEMENT / EMOTIONAL QUALITY / FROM T / FROM T# ──
        if (type === 'movement_quality_table') {
            const gridId = `mqt_${pId}_${eId}`;
            const existing = data.rows ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'movement_quality_table', data: data };
            return `
                <div id="grid_${gridId}" class="fnh-mqt-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][movement_quality_table_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-mqt-add-row" data-grid="${gridId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-mqt-del-row" data-grid="${gridId}">− Remove Row</button>
                </div>
                <small class="text-muted mt-1 d-block">Each row: Movement name (with color) | Emotional Quality | From T | From T#</small>`;
        }

        // ── centre_character_table: CENTRE / CHARACTER / WHAT HOME FEELS LIKE ──
        if (type === 'centre_character_table') {
            const gridId = `cct_${pId}_${eId}`;
            const existing = data.rows ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'centre_character_table', data: data };
            return `
                <div id="grid_${gridId}" class="fnh-cct-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][centre_character_table_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-cct-add-row" data-grid="${gridId}">＋ Add Row</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-cct-del-row" data-grid="${gridId}">− Remove Row</button>
                </div>
                <small class="text-muted mt-1 d-block">Each row: Centre (with color) | Character | What Home Feels Like</small>`;
        }

        // ── functional_flow: FUNCTIONAL FLOW chain ──
        if (type === 'functional_flow') {
            const gridId = `ff_${pId}_${eId}`;
            const existing = data.steps ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'functional_flow', data: data };
            return `
                <div class="mb-2">
                    <label class="form-label fw-semibold">Flow Title</label>
                    <input type="text" class="form-control fnh-ff-title" data-grid="${gridId}"
                        value="${escapeHtml(data.title)}" placeholder="FUNCTIONAL FLOW — EXTENDED WITH OPEN ENDING">
                </div>
                <div id="grid_${gridId}" class="fnh-ff-grid d-flex flex-wrap gap-2 align-items-center mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][functional_flow_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-ff-add-step" data-grid="${gridId}">＋ Add Step</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-ff-del-step" data-grid="${gridId}">− Remove Step</button>
                </div>
                <small class="text-muted mt-1 d-block">Each step: Label + Color (e.g. T#, S#, D, D#, Db, (open))</small>`;
        }


        // ── section_heading: Simple heading ──
        if (type === 'section_heading') {
            return `
                <label class="form-label fw-semibold">Heading Text</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][text]"
                    class="form-control" value="${escapeHtml(data.text)}" placeholder="Developer Reference — All Element Types">`;
        }

        // ── exploring_section: Section with formula tags ──
        if (type === 'exploring_section') {
            const gridId = `es_${pId}_${eId}`;
            const existing = data.formulas ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'exploring_section', data: data };
            return `
                <div class="row mb-2">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Title</label>
                        <input type="text" class="form-control fnh-es-title" data-grid="${gridId}"
                            value="${escapeHtml(data.title)}" placeholder="Exploring Verse">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Subtitle</label>
                        <input type="text" class="form-control fnh-es-subtitle" data-grid="${gridId}"
                            value="${escapeHtml(data.subtitle)}" placeholder="Verse">
                    </div>
                </div>
                <label class="form-label fw-semibold">Formula Tags</label>
                <div id="grid_${gridId}" class="fnh-es-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][exploring_section_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-es-add" data-grid="${gridId}">＋ Add Formula</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-es-del" data-grid="${gridId}">− Remove Formula</button>
                </div>`;
        }

        // ── centre_identity_card: Centre card(s) — single or grid ──
        if (type === 'centre_identity_card') {
            const gridId = `cic_${pId}_${eId}`;
            const existing = data.centres ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'centre_identity_card', data: data };
            return `
                <label class="form-label fw-semibold">Centre Identity Cards <small class="text-muted fw-normal">— 1 card = single, 2+ = grid</small></label>
                <div id="grid_${gridId}" class="fnh-cic-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][centre_identity_card_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-cic-add" data-grid="${gridId}">＋ Add Centre Card</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-cic-del" data-grid="${gridId}">− Remove Card</button>
                </div>`;
        }

        // ── form_identity_card: Form card(s) — single or pair ──
        if (type === 'form_identity_card') {
            const gridId = `fic_${pId}_${eId}`;
            const existing = data.cards ? JSON.stringify(data) : '';
            window._pendingFnhGrids = window._pendingFnhGrids || {};
            window._pendingFnhGrids[gridId] = { type: 'form_identity_card', data: data };
            return `
                <label class="form-label fw-semibold">Form Identity Cards <small class="text-muted fw-normal">— 1 card = single, 2 = pair</small></label>
                <div id="grid_${gridId}" class="fnh-fic-grid mb-2"></div>
                <textarea name="pages[${pId}][elements][${eId}][data][form_identity_card_json]" class="d-none" id="json_${gridId}">${escapeHtml(existing)}</textarea>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm fnh-fic-add" data-grid="${gridId}">＋ Add Form Card</button>
                    <button type="button" class="btn btn-outline-danger btn-sm fnh-fic-del" data-grid="${gridId}">− Remove Card</button>
                </div>`;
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
            Object.entries(window._pendingTableGrids).forEach(([tableId, info]) => {
                if (document.getElementById(`grid_${tableId}`)) {
                    initTableGrid(tableId, info.rows, info.data);
                    delete window._pendingTableGrids[tableId];
                }
            });
        }
        // Initialize beat grid if this element is a sentence_visual
        if (window._pendingBeatGrids) {
            Object.entries(window._pendingBeatGrids).forEach(([gridId, gData]) => {
                if (document.getElementById(`grid_${gridId}`) && !beatGrids[gridId]) {
                    initBeatGrid(gridId, gData);
                    delete window._pendingBeatGrids[gridId];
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
                        ${Object.keys(getActiveLabels()).map(t =>
                            `<option value="${t}">${getActiveLabels()[t]}</option>`).join('')}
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
        Object.entries(window._pendingTableGrids).forEach(([tableId, info]) => {
            initTableGrid(tableId, info.rows, info.data);
        });
        delete window._pendingTableGrids;
    }
    // Initialize any pending beat grids (queued during elementFields for 'sentence_visual' type)
    if (window._pendingBeatGrids) {
        Object.entries(window._pendingBeatGrids).forEach(([gridId, gData]) => {
            initBeatGrid(gridId, gData);
        });
        delete window._pendingBeatGrids;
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

        .tbl-grid .cell-bold-btn {
            width:18px; height:18px; border:1px solid #ccc; border-radius:3px;
            font-weight:900; font-size:10px; cursor:pointer; display:flex;
            align-items:center; justify-content:center; flex-shrink:0;
            background:#fff; color:#999; line-height:1;
        }
        .tbl-grid .cell-bold-btn.active { background:#2457E6; color:#fff; border-color:#2457E6; }
        .tbl-grid .col-head { text-align:center; font-size:9px; color:#aaa; padding:1px 3px; font-weight:600; white-space:nowrap; }
        .tbl-grid .row-head { text-align:center; font-size:9px; color:#aaa; padding:1px 4px; font-weight:600; vertical-align:middle; width:24px; }
        /* ── Row / Column color picker styles ─────────────────────────── */
        .tbl-grid .col-color-wrap { text-align:center; padding:2px 4px; }
        .tbl-grid .row-color-wrap { vertical-align:middle; padding:2px 4px; }
        .tbl-grid .rc-color-btn {
            width:18px; height:18px; border-radius:3px; border:2px solid #ccc;
            cursor:pointer; padding:0; position:relative; background:transparent;
            display:inline-block; transition: border-color .15s, box-shadow .15s;
        }
        .tbl-grid .rc-color-btn:hover { border-color:#666; box-shadow:0 0 0 2px rgba(36,87,230,.15); }
        .tbl-grid .rc-color-input {
            position:absolute; opacity:0; width:18px; height:18px; cursor:pointer; top:0; left:0;
        }
        .tbl-grid .rc-label { font-size:9px; color:#aaa; font-weight:600; display:block; line-height:1; margin-bottom:2px; }
        /* ── Beat Grid (Sentence Visual) styles ────────────────────────── */
        .beat-grid-scroll {
            overflow-x:auto; max-width:100%; padding:4px 0;
            -webkit-overflow-scrolling:touch;
            scrollbar-width:thin; scrollbar-color:#adb5bd transparent;
        }
        .beat-grid-scroll::-webkit-scrollbar { height:6px; }
        .beat-grid-scroll::-webkit-scrollbar-thumb { background:#adb5bd; border-radius:3px; }
        .beat-grid-row { display:flex; gap:8px; width:max-content; padding:4px; }
        .beat-card {
            border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 8px 8px 10px;
            background: #fff; min-width: 148px; max-width: 180px;
            display: flex; flex-direction: column; gap: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,.07); transition: box-shadow .2s, border-color .2s;
            position: relative;
        }
        .beat-card.beat-pair { max-width: max-content; border-color: #c7d2fe; background: #f8f8ff; }
        .beat-card:hover { box-shadow: 0 4px 16px rgba(99,102,241,.13); border-color: #a5b4fc; }
        .pair-side { display: flex; flex-direction: column; gap: 4px; min-width: 148px; max-width: 180px; padding: 6px; }
        .pair-arrow { display: flex; align-items: center; padding: 0 6px; font-weight: bold; font-size: 22px; color: #94a3b8; padding-bottom: 60px; }
        .beat-num { text-align:center; font-size:10px; color:#94a3b8; font-weight:700; letter-spacing:.5px; }
        .beat-preview {
            border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 10px 6px 7px;
            min-height: 70px; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 3px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); position: relative;
        }
        .beat-preview.is-empty { border-style:dashed; border-color:#cbd5e1; }
        .beat-func { font-weight:800; font-size:15px; line-height:1.2; }
        .beat-func sup { font-size:10px; vertical-align:super; font-weight:700; }
        .beat-notes-row { font-size:12px; color:#334155; letter-spacing:.5px; }
        .beat-note { font-weight:500; }
        .beat-note.hi { font-weight:900; }
        .beat-bar { height:5px; width:88%; border-radius:3px; margin-top:3px; }
        .beat-dash { font-size:20px; color:#cbd5e1; font-weight:300; }
        .beat-ann { font-size:8px; color:#64748b; text-transform:uppercase; letter-spacing:.5px; font-weight:700;
            position:absolute; top:3px; left:50%; transform:translateX(-50%); white-space:nowrap; }
        .beat-fields { display:flex; flex-direction:column; gap:4px; }
        .beat-fields select, .beat-fields input[type=text], .beat-fields input[type=number] {
            font-size: 11px !important; padding: 3px 5px !important; border-radius: 5px !important;
        }
        /* Color swatch — bigger, friendlier for non-technical admins */
        .bg-swatch {
            width: 24px; height: 24px; border-radius: 5px; border: 2px solid #d1d5db;
            cursor: pointer; display: inline-flex; align-items: center; justify-content: center;
            flex-shrink: 0; position: relative; transition: border-color .15s, box-shadow .15s;
        }
        .bg-swatch:hover { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
        .bg-swatch input[type=color] {
            position: absolute; opacity: 0; width: 100%; height: 100%; cursor: pointer; top: 0; left: 0; border: none; padding: 0;
        }
        /* Field label */
        .bg-field-label {
            font-size: 8px; color: #9ca3af; font-weight: 700; text-transform: uppercase;
            letter-spacing: .5px; line-height: 1; white-space: nowrap;
        }
        /* Color strip — organized row of color pickers */
        .bg-color-strip {
            display: flex; gap: 5px; align-items: flex-end; flex-wrap: wrap;
            padding: 6px 7px; background: #f9fafb; border-radius: 8px;
            border: 1px solid #e5e7eb; margin-top: 3px;
        }
        .bg-color-item { display: flex; flex-direction: column; align-items: center; gap: 3px; }
        /* Hi Note input tooltip hint */
        .bg-hi-note-wrap { display: flex; flex-direction: column; gap: 2px; }
        .bg-hi-note-wrap input { border: 1.5px solid #fca5a5 !important; background: #fff7f7 !important; }
        .bg-hi-note-wrap input:focus { border-color: #ef4444 !important; box-shadow: 0 0 0 2px rgba(239,68,68,.15) !important; }
    `).appendTo('head');


    function initTableGrid(tableId, rows, srcData) {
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

        // Restore row/col colors from saved data if available
        if (srcData && Array.isArray(srcData.row_colors)) {
            tableRowColors[tableId] = srcData.row_colors.slice(0, numRows);
        } else {
            tableRowColors[tableId] = new Array(numRows).fill('');
        }
        if (srcData && Array.isArray(srcData.col_colors)) {
            tableColColors[tableId] = srcData.col_colors.slice(0, numCols);
        } else {
            tableColColors[tableId] = new Array(numCols).fill('');
        }

        renderTableGrid(tableId);
    }

    function renderTableGrid(tableId) {
        const grid = tableGrids[tableId];
        if (!grid || !grid.length) return;
        const numRows = grid.length;
        const numCols = grid[0].length;
        const rColors = tableRowColors[tableId] || [];
        const cColors = tableColColors[tableId] || [];

        // ── Header row: empty corner + column color pickers ──
        let html = '<table class="tbl-grid"><thead>';
        // Column label row
        html += '<tr><th></th>';
        for (let c = 0; c < numCols; c++) {
            html += `<th class="col-head">C${c+1}</th>`;
        }
        html += '</tr>';
        // Column color picker row
        html += '<tr><th></th>';
        for (let c = 0; c < numCols; c++) {
            const cc = cColors[c] || '';
            const ccStyle = cc ? `background:${cc}; border-color:${cc}` : '';
            html += `<th class="col-color-wrap">
                <span class="rc-color-btn" title="Color entire column C${c+1} (double-click to clear)" style="${ccStyle}">
                    <input type="color" class="rc-color-input col-color-picker" data-tbl="${tableId}" data-c="${c}" value="${cc || '#ffffff'}">
                </span>
            </th>`;
        }
        html += '</tr></thead><tbody>';

        // ── Data rows ──
        for (let r = 0; r < numRows; r++) {
            html += `<tr>`;
            // Row header + row color picker
            const rc = rColors[r] || '';
            const rcStyle = rc ? `background:${rc}; border-color:${rc}` : '';
            html += `<td class="row-head">
                <span class="rc-label">R${r+1}</span>
                <span class="rc-color-btn" title="Color entire row R${r+1} (double-click to clear)" style="${rcStyle}">
                    <input type="color" class="rc-color-input row-color-picker" data-tbl="${tableId}" data-r="${r}" value="${rc || '#ffffff'}">
                </span>
            </td>`;
            for (let c = 0; c < numCols; c++) {
                const cell = grid[r][c];
                // Priority: individual cell bg_color > row color > column color
                // If the row has a color, column color is ignored for this row
                const effectiveBg = cell.bg_color || (rc ? rc : (cColors[c] || ''));
                const bgStyle = effectiveBg ? `background:${effectiveBg}; border-color:${effectiveBg}` : '';
                const boldClass = cell.bold ? ' active' : '';
                const wrapBg = effectiveBg ? `background:${effectiveBg}20` : '';
                html += `<td>
                    <div class="cell-wrap" style="${wrapBg}">
                        <input type="text" class="cell-text" data-tbl="${tableId}" data-r="${r}" data-c="${c}"
                            value="${escapeHtml(cell.text)}" placeholder="..." style="${cell.bold ? 'font-weight:700' : ''}">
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

        // Persist row & column colors
        const rColors = tableRowColors[tableId] || [];
        const cColors = tableColColors[tableId] || [];
        if (rColors.some(c => c)) payload.row_colors = rColors;
        if (cColors.some(c => c)) payload.col_colors = cColors;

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

        // Resize row/col color arrays to match new dimensions
        const oldRC = tableRowColors[tableId] || [];
        const oldCC = tableColColors[tableId] || [];
        tableRowColors[tableId] = Array.from({length: newRows}, (_, i) => oldRC[i] || '');
        tableColColors[tableId] = Array.from({length: newCols}, (_, i) => oldCC[i] || '');

        renderTableGrid(tableId);
    }

    // ─── Event Delegation for Table Grid ───────────────────────────────────
    // Cell text change
    $(document).on('input', '.cell-text', function() {
        const t = $(this).data('tbl'), r = $(this).data('r'), c = $(this).data('c');
        if (tableGrids[t]) { tableGrids[t][r][c].text = $(this).val(); serializeTableGrid(t); }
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
        (tableRowColors[t] = tableRowColors[t] || []).push('');
        $(`.tbl-rows[data-tbl="${t}"]`).val(g.length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-add-col', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g) return;
        g.forEach(row => row.push({text:'',color:'',bg_color:'',bold:false}));
        (tableColColors[t] = tableColColors[t] || []).push('');
        $(`.tbl-cols[data-tbl="${t}"]`).val(g[0].length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-del-row', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g || g.length <= 1) return;
        g.pop();
        (tableRowColors[t] || []).pop();
        $(`.tbl-rows[data-tbl="${t}"]`).val(g.length);
        renderTableGrid(t);
    });
    $(document).on('click', '.tbl-del-col', function() {
        const t = $(this).data('tbl'), g = tableGrids[t]; if(!g || g[0].length <= 1) return;
        g.forEach(row => row.pop());
        (tableColColors[t] || []).pop();
        $(`.tbl-cols[data-tbl="${t}"]`).val(g[0].length);
        renderTableGrid(t);
    });

    // ─── Row Color Picker ──────────────────────────────────────────────────
    $(document).on('input', '.row-color-picker', function() {
        const t = $(this).data('tbl'), r = $(this).data('r');
        const color = $(this).val();
        if (!tableGrids[t]) return;
        // Only store in row colors — do NOT write to individual cell.bg_color
        tableRowColors[t][r] = color;
        serializeTableGrid(t);
        renderTableGrid(t);
    });
    // Double-click row color to clear
    $(document).on('dblclick', '.row-color-picker', function(e) {
        e.preventDefault(); e.stopPropagation();
        const t = $(this).data('tbl'), r = $(this).data('r');
        if (!tableGrids[t]) return;
        tableRowColors[t][r] = '';
        serializeTableGrid(t);
        renderTableGrid(t);
    });

    // ─── Column Color Picker ───────────────────────────────────────────────
    $(document).on('input', '.col-color-picker', function() {
        const t = $(this).data('tbl'), c = $(this).data('c');
        const color = $(this).val();
        if (!tableGrids[t]) return;
        // Only store in col colors — do NOT write to individual cell.bg_color
        tableColColors[t][c] = color;
        serializeTableGrid(t);
        renderTableGrid(t);
    });
    // Double-click col color to clear
    $(document).on('dblclick', '.col-color-picker', function(e) {
        e.preventDefault(); e.stopPropagation();
        const t = $(this).data('tbl'), c = $(this).data('c');
        if (!tableGrids[t]) return;
        tableColColors[t][c] = '';
        serializeTableGrid(t);
        renderTableGrid(t);
    });

    /* ═══════════════════════════════════════════════════════════════════════
     * BEAT GRID (SENTENCE VISUAL) — Visual builder functions
     * ═══════════════════════════════════════════════════════════════════════ */

    function newChordBeat() {
        return { type:'chord', function:'T', superscript:'', notes:'1 3 5', highlighted_notes:'', highlight_color:'#DC2626', bottom_bar_color:FUNC_COLORS.T, annotation:'', span:1, bg_color:'', root_annotation:'' };
    }
    function newEmptyBeat() {
        return { type:'empty', function:'', superscript:'', notes:'', highlighted_notes:'', highlight_color:'', bottom_bar_color:'', annotation:'' };
    }
    function newPairBeat() {
        return {
            type: 'pair',
            variant: 'B',
            left:  { function:'T', superscript:'', notes:'1 3 5', highlighted_notes:'', highlight_color:'#DC2626', bottom_bar_color:FUNC_COLORS.T, annotation:'OLD', span:1, bg_color:'', root_annotation:'' },
            right: { function:'D', superscript:'', notes:'5 7 2', highlighted_notes:'', highlight_color:'#DC2626', bottom_bar_color:FUNC_COLORS.D, annotation:'NEW', span:1, bg_color:'', root_annotation:'' },
        };
    }
    function newHeldSegment(world, from, to, weight, notes, root) {
        return { world, beat_from: from, beat_to: to, weight, notes, root: root || '' };
    }
    function newHeldRow() {
        return {
            title: '',
            mode: 'held',
            segments: [
                newHeldSegment('T#', 0, 3, 4, '1 3# 5', '1 = A#'),
                newHeldSegment('S#', 4, 5, 2, '4 6 1', '1 = E'),
                newHeldSegment('D', 6, 7, 2, '7 2 4', '1 = D'),
                newHeldSegment('T#', 8, 8, 1, '1 3# 5', '1 = A#'),
            ]
        };
    }
    // Helper: normalise a raw chord sub-object from stored data
    function normChordSub(b) {
        if (!b || typeof b !== 'object') return newChordBeat();
        const nArr = Array.isArray(b.notes) ? b.notes : (b.notes || '').split(/\s+/).filter(n=>n);
        const hiNotes = Array.isArray(b.highlighted_notes)
            ? b.highlighted_notes.map(h => {
                let idx = typeof h === 'object' ? h.index : h;
                return nArr[idx] !== undefined ? nArr[idx] : idx;
            }).join(',')
            : (b.highlighted_notes || '');
        const hiColor = (Array.isArray(b.highlighted_notes) && b.highlighted_notes.length > 0 && typeof b.highlighted_notes[0] === 'object')
            ? b.highlighted_notes[0].color
            : (b.highlight_color || '#DC2626');
        return {
            function:         b.function || 'T',
            superscript:      b.superscript || '',
            notes:            Array.isArray(b.notes) ? b.notes.join(' ') : (b.notes || ''),
            highlighted_notes: hiNotes,
            highlight_color:  hiColor,
            func_color:       b.func_color || '',
            sup_color:        b.sup_color || '',
            bottom_bar_color: b.bottom_bar_color || FUNC_COLORS[b.function] || '#2457E6',
            annotation:       b.annotation || '',
            span:             (parseInt(b.span) > 1) ? parseInt(b.span) : 1,
            bg_color:         b.bg_color || '',
            root_annotation:  b.root_annotation || '',
        };
    }

    function normBeat(b) {
        if (b.type === 'pair') {
            return { type: 'pair', variant: b.variant || 'B', left: normChordSub(b.left), right: normChordSub(b.right) };
        }
        if (b.type === 'empty') {
            return { type: 'empty', annotation: b.annotation || '' };
        }
        // chord (default)
        return {
            type:             'chord',
            function:         b.function || 'T',
            superscript:      b.superscript || '',
            notes:            Array.isArray(b.notes) ? b.notes.join(' ') : (b.notes || ''),
            highlighted_notes: Array.isArray(b.highlighted_notes)
                ? b.highlighted_notes.map(h => {
                    let idx = typeof h === 'object' ? h.index : h;
                    let nArr = Array.isArray(b.notes) ? b.notes : (b.notes || '').split(/\s+/).filter(n=>n);
                    return nArr[idx] !== undefined ? nArr[idx] : idx;
                }).join(',')
                : (b.highlighted_notes || ''),
            highlight_color:  (Array.isArray(b.highlighted_notes) && b.highlighted_notes.length > 0 && typeof b.highlighted_notes[0] === 'object')
                ? b.highlighted_notes[0].color
                : (b.highlight_color || '#DC2626'),
            func_color:       b.func_color || '',
            sup_color:        b.sup_color || '',
            bottom_bar_color: b.bottom_bar_color || FUNC_COLORS[b.function] || '#2457E6',
            annotation:       b.annotation || '',
            span:             (parseInt(b.span) > 1) ? parseInt(b.span) : 1,
            bg_color:         b.bg_color || '',
            root_annotation:  b.root_annotation || '',
        };
    }

    function notesToString(notes) {
        if (!Array.isArray(notes)) return notes || '';
        return notes.map(n => typeof n === 'object' ? (n.number || '') : n).filter(Boolean).join(' ');
    }

    function rootToText(root) {
        if (!root || typeof root !== 'object') return root || '';
        if (root.degree && root.pitch) return `${root.degree} = ${root.pitch}`;
        return root.pitch || root.degree || '';
    }

    function canonicalFunctionToChord(fn, role) {
        const chord = normChordSub({
            function: fn.world || 'T',
            notes: notesToString(fn.notes || []),
            annotation: role ? role.toUpperCase() : '',
        });
        return chord;
    }

    function canonicalCellToBeat(cell) {
        const functions = Array.isArray(cell.functions) ? cell.functions : [];
        if (functions.length === 0) return newEmptyBeat();
        if (functions.length === 2) {
            return {
                type: 'pair',
                variant: (cell.reframe || {}).variant || 'B',
                left: {
                    ...canonicalFunctionToChord(functions.find(f => f.reframe_role === 'old') || functions[0], 'old'),
                    root_annotation: rootToText(((cell.reframe || {}).roots || {}).old),
                },
                right: {
                    ...canonicalFunctionToChord(functions.find(f => f.reframe_role === 'new') || functions[1], 'new'),
                    root_annotation: rootToText(((cell.reframe || {}).roots || {}).new),
                },
            };
        }

        return canonicalFunctionToChord(functions[0]);
    }

    function canonicalRowsToEditorRows(rows) {
        return rows.map(r => {
            if ((r.mode || 'cells') === 'held') {
                return {
                    title: r.label || '',
                    mode: 'held',
                    segments: (r.segments || []).map(s => ({
                        world: s.world || 'T',
                        beat_from: parseInt(s.beat_from) || 0,
                        beat_to: parseInt(s.beat_to) || 0,
                        weight: parseFloat(s.weight) || 1,
                        notes: notesToString(s.notes || []),
                        root: rootToText(s.root),
                    })),
                };
            }

            const maxBeat = Math.max(...(r.cells || []).map(c => parseInt(c.beat) || 1), 1);
            const beats = Array.from({ length: maxBeat }, () => newEmptyBeat());
            (r.cells || []).forEach(c => {
                const idx = Math.max(0, (parseInt(c.beat) || 1) - 1);
                beats[idx] = canonicalCellToBeat(c);
            });
            return { title: r.label || '', mode: 'cells', beats };
        });
    }

    function initBeatGrid(gridId, data) {
        let rows = [];
        if (data.type === 'sentence_block' && data.rows && Array.isArray(data.rows)) {
            rows = canonicalRowsToEditorRows(data.rows);
            if ($(`.bg-title[data-bg="${gridId}"]`).length && data.label) {
                $(`.bg-title[data-bg="${gridId}"]`).val(data.label);
            }
        } else if (data.rows && Array.isArray(data.rows)) {
            rows = data.rows.map(r => ({
                title: r.title || '',
                mode: r.mode || 'cells',
                beats: (r.beats || []).map(b => normBeat(b))
            }));
        } else if (data.beats && Array.isArray(data.beats)) {
            // Legacy format migration — no title (blank row)
            rows = [{
                title: '',
                beats: data.beats.map(b => normBeat(b))
            }];
        } else {
            // Fresh empty grid — no title by default
            rows = [{
                title: '',
                mode: 'cells',
                beats: [newChordBeat(), newEmptyBeat(), newEmptyBeat(), newEmptyBeat()]
            }];
        }
        beatGrids[gridId] = { rows };
        renderBeatGrid(gridId);
    }

    // ── Build the inner HTML for a single chord sub-beat (left or right of pair) ──
    function buildChordSubHtml(gridId, rowIdx, beatIdx, side, chord) {
        const fcText = chord.func_color || FUNC_COLORS[chord.function] || chord.bottom_bar_color || '#94a3b8';
        const fcSup = chord.sup_color || fcText;
        const fcBar = chord.bottom_bar_color || FUNC_COLORS[chord.function] || '#94a3b8';
        const sup = chord.superscript ? `<sup style="color:${fcSup}">${escapeHtml(chord.superscript)}</sup>` : '';
        const notes = chord.notes ? chord.notes.split(/\s+/).filter(n => n) : [];
        const hiStrings = chord.highlighted_notes ? String(chord.highlighted_notes).split(',').map(x => x.trim()) : [];
        const hiCol = chord.highlight_color || '#DC2626';
        const nHtml = notes.map((n, ni) => {
            const isHi = hiStrings.includes(n);
            return `<span class="beat-note${isHi ? ' hi' : ''}" style="${isHi ? 'color:' + hiCol : ''}">${escapeHtml(n)}</span>`;
        }).join(' ');

        let h = `<div class="pair-side">`;
        h += `<div class="beat-preview">`;
        if (chord.annotation) h += `<div class="beat-ann">${escapeHtml(chord.annotation)}</div>`;
        h += `<div class="beat-func" style="color:${fcText}">${escapeHtml(chord.function)}${sup}</div>`;
        h += `<div class="beat-notes-row">${nHtml}</div>`;
        h += `<div class="beat-bar" style="background:${fcBar}"></div>`;
        h += `</div>`; // close preview
        // Edit fields for this sub-beat
        h += `<div class="beat-fields mt-1">`;
        
        h += `<div class="d-flex gap-1 align-items-end">`;
        h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Func</div><select class="form-select form-select-sm bg-pair-func" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" style="width:55px">`;
        h += `<option value="T" ${chord.function === 'T' ? 'selected' : ''}>T</option>`;
        h += `<option value="S" ${chord.function === 'S' ? 'selected' : ''}>S</option>`;
        h += `<option value="D" ${chord.function === 'D' ? 'selected' : ''}>D</option>`;
        h += `<option value="_custom" ${!['T','S','D',''].includes(chord.function) ? 'selected' : ''}>Other</option>`;
        h += `</select></div>`;
        h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">#</div><input type="text" class="form-control form-control-sm bg-pair-super" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.superscript)}" placeholder="#" style="width:38px" title="Superscript"></div>`;
        h += `</div>`;
        
        if (!['T','S','D',''].includes(chord.function)) {
            h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Custom Label</div><input type="text" class="form-control form-control-sm bg-pair-func-custom-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.function)}" placeholder="Label"></div>`;
        }
        
        h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Notes</div><input type="text" class="form-control form-control-sm bg-pair-notes" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.notes)}" placeholder="1 3 5" title="Notes"></div>`;
        h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Top Annotation</div><input type="text" class="form-control form-control-sm bg-pair-ann" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.annotation)}" placeholder="e.g. OLD/NEW" title="Annotation e.g. OLD/NEW"></div>`;
        
        h += `<div class="bg-color-strip">`;
        h += `<div class="bg-color-item"><div class="bg-field-label" title="Type the note to highlight, e.g. 3">Hi Note</div><input type="text" class="form-control form-control-sm bg-pair-hi-idx-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.highlighted_notes)}" placeholder="e.g. 3" style="width:46px;font-size:11px;border:1.5px solid #fca5a5;background:#fff7f7;" title="Type the note you want to highlight (e.g. 3). For multiple: 1,3"></div>`;
        h += `<div class="bg-color-item"><div class="bg-field-label" title="Func symbol color">Fnc</div><span class="bg-swatch" title="Func color — right-click to type hex" style="background:${chord.func_color || fcText}"><input type="color" class="bg-pair-func-color-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${chord.func_color || fcText}"></span></div>`;
        h += `<div class="bg-color-item"><div class="bg-field-label" title="Superscript color">Sup</div><span class="bg-swatch" title="Superscript color — right-click to type hex" style="background:${chord.sup_color || fcText}"><input type="color" class="bg-pair-sup-color-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${chord.sup_color || fcText}"></span></div>`;
        h += `<div class="bg-color-item"><div class="bg-field-label" style="color:#ef4444;" title="Color of the highlighted note">Hi ●</div><span class="bg-swatch" title="Highlighted note color — right-click to type hex" style="background:${chord.highlight_color || '#DC2626'}"><input type="color" class="bg-pair-hi-color-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${chord.highlight_color || '#DC2626'}"></span></div>`;
        h += `<div class="bg-color-item"><div class="bg-field-label" title="Bottom bar color">Bar</div><span class="bg-swatch" title="Bar color — right-click to type hex" style="background:${chord.bottom_bar_color || fcBar}"><input type="color" class="bg-pair-bar-color" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${chord.bottom_bar_color || fcBar}"></span></div>`;
        h += `<div class="bg-color-item"><div class="bg-field-label" title="Card background tint">Tint</div><span class="bg-swatch" title="Card tint — right-click hex, double-click clear" style="background:${chord.bg_color || '#ffffff'}"><input type="color" class="bg-pair-bg-color-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${chord.bg_color || '#ffffff'}"></span></div>`;
        h += `</div>`;

        
        h += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Root Label</div><input type="text" class="form-control form-control-sm bg-pair-root-ann-in" data-bg="${gridId}" data-idx="${beatIdx}" data-row="${rowIdx}" data-side="${side}" value="${escapeHtml(chord.root_annotation || '')}" placeholder="e.g. 1 = A\u266f" title="Root annotation (shown when Show Root is active)"></div>`;
        h += `</div>`;
        h += `</div>`; // close pair-side
        return h;
    }

    function renderBeatGrid(gridId) {
        const grid = beatGrids[gridId];
        if (!grid) return;
        let html = '';

        grid.rows.forEach((row, rowIdx) => {
            html += `<div class="beat-grid-row-container mb-3 border-bottom pb-2">`;
            html += `<div class="d-flex justify-content-between align-items-center mb-2" style="position: sticky; left: 0;">`;
            html += `<input type="text" class="form-control form-control-sm bg-row-title fw-bold text-muted border-0 bg-transparent px-0" data-bg="${gridId}" data-row="${rowIdx}" value="${escapeHtml(row.title)}" placeholder="Row title (optional – leave blank to hide)" style="width: 260px; font-size:12px; letter-spacing:0.5px; text-transform:uppercase; opacity:${row.title ? '1' : '0.45'};">`;            html += `<span class="text-muted ms-1" style="font-size:10px;" title="Row title is optional. Leave blank and it won't appear in the app.">ℹ</span>`;
            html += `<div>`;
            html += `<button type="button" class="btn btn-sm btn-outline-success bg-add-beat me-2" data-bg="${gridId}" data-row="${rowIdx}">＋ Add Beat</button>`;
            html += `<button type="button" class="btn btn-sm btn-outline-danger bg-del-beat me-2" data-bg="${gridId}" data-row="${rowIdx}">− Remove Beat</button>`;
            html += `<button type="button" class="btn btn-sm btn-outline-danger bg-del-row" data-bg="${gridId}" data-row="${rowIdx}">✕ Remove Row</button>`;
            html += `</div>`;
            html += `</div>`;
            html += `<div class="beat-grid-row">`;
            
            if ((row.mode || 'cells') === 'held') {
                html += `<div class="beat-grid-row held-editor-row">`;
                (row.segments || []).forEach((segment, sIdx) => {
                    const color = FUNC_COLORS[segment.world] || '#2457E6';
                    html += `<div class="beat-card held-segment-card" style="min-width:170px;border-bottom:3px solid ${color};background:${color}12">`;
                    html += `<div class="beat-num">${parseInt(segment.beat_from) + 1}-${parseInt(segment.beat_to) + 1}</div>`;
                    html += `<div class="beat-preview"><div class="beat-func" style="color:${color}">${escapeHtml(segment.world)}</div><div class="beat-notes-row">${escapeHtml(segment.notes || '')}</div><div class="beat-bar" style="background:${color}"></div></div>`;
                    html += `<div class="beat-fields mt-1">`;
                    html += `<div class="d-flex gap-1"><input class="form-control form-control-sm bg-held-world" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${escapeHtml(segment.world)}" placeholder="T#"><input type="number" min="0" class="form-control form-control-sm bg-held-from" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${segment.beat_from}" title="Beat from, 0-based"><input type="number" min="0" class="form-control form-control-sm bg-held-to" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${segment.beat_to}" title="Beat to, 0-based"></div>`;
                    html += `<input class="form-control form-control-sm mt-1 bg-held-notes" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${escapeHtml(segment.notes || '')}" placeholder="1 3# 5">`;
                    html += `<div class="d-flex gap-1 mt-1"><input type="number" step="0.1" min="0.1" class="form-control form-control-sm bg-held-weight" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${segment.weight || 1}" title="Weight"><input class="form-control form-control-sm bg-held-root" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}" value="${escapeHtml(segment.root || '')}" placeholder="1 = A#"></div>`;
                    html += `<button type="button" class="btn btn-sm btn-outline-danger mt-1 bg-held-del-segment" data-bg="${gridId}" data-row="${rowIdx}" data-seg="${sIdx}">Remove</button>`;
                    html += `</div></div>`;
                });
                html += `</div></div>`;
                return;
            }

            let beatNum = 1;
            row.beats.forEach((beat, i) => {
                if (beat.type === 'pair') {
                    const thisSpan = parseInt(beat.span) > 1 ? parseInt(beat.span) : 1;
                    const beatNumLabel = thisSpan > 1
                        ? `${beatNum}<span style="font-size:8px;color:#94a3b8;margin-left:1px;">–${beatNum + thisSpan - 1}</span><span style="font-size:8px;color:#c7d2fe;margin-left:2px;">×${thisSpan}</span>`
                        : `${beatNum}`;
                    html += `<div class="beat-card beat-pair" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}">`;
                    html += `<div class="beat-num">${beatNumLabel}</div>`;
                    beatNum += thisSpan;
                    html += `<div class="d-flex align-items-stretch gap-0">`;
                    html += buildChordSubHtml(gridId, rowIdx, i, 'left',  beat.left);
                    html += `<div class="pair-arrow">&#x276F;</div>`;
                    html += buildChordSubHtml(gridId, rowIdx, i, 'right', beat.right);
                    html += `</div>`;
                    // Type selector to allow changing away from pair
                    html += `<div class="beat-fields mt-1">`;
                    html += `<div class="d-flex gap-1 align-items-end">`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Type</div><select class="form-select form-select-sm bg-type-sel" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" style="width:auto">`;
                    html += `<option value="chord">Chord</option>`;
                    html += `<option value="empty">Empty</option>`;
                    html += `<option value="pair" selected>Pair</option>`;
                    html += `</select></div>`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Variant</div><select class="form-select form-select-sm bg-pair-variant" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" style="width:96px">`;
                    html += `<option value="A" ${(beat.variant || 'B') === 'A' ? 'selected' : ''}>A Split</option>`;
                    html += `<option value="B" ${(beat.variant || 'B') === 'B' ? 'selected' : ''}>B Mini</option>`;
                    html += `</select></div>`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Span</div><input type="number" min="1" max="16" class="form-control form-control-sm bg-span-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.span || 1}" style="width:42px" title="Span"></div>`;
                    html += `</div>`;
                    html += `</div>`;
                    html += `</div>`;
                    return;
                }

                const isChord = beat.type === 'chord';
                const isEmpty = beat.type === 'empty';
                const thisSpan = isChord && parseInt(beat.span) > 1 ? parseInt(beat.span) : 1;
                const fcText = isChord ? (beat.func_color || FUNC_COLORS[beat.function] || beat.bottom_bar_color || '#94a3b8') : '#94a3b8';
                const fcSup = isChord ? (beat.sup_color || fcText) : '#94a3b8';
                const fcBar = isChord ? (beat.bottom_bar_color || FUNC_COLORS[beat.function] || '#94a3b8') : '#94a3b8';
                // Beat background tint (hex color + 22 alpha suffix for ~13% opacity)
                const beatBgStyle = isChord && beat.bg_color ? `background:${beat.bg_color}22;border-color:${beat.bg_color}88;` : '';

                const beatNumLabel = thisSpan > 1
                    ? `${beatNum}<span style="font-size:8px;color:#94a3b8;margin-left:1px;">–${beatNum + thisSpan - 1}</span><span style="font-size:8px;color:#c7d2fe;margin-left:2px;">×${thisSpan}</span>`
                    : `${beatNum}`;

                html += `<div class="beat-card" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" style="${beatBgStyle}">`;
                html += `<div class="beat-num">${beatNumLabel}</div>`;
                beatNum += thisSpan;

                // Preview
                html += `<div class="beat-preview ${isEmpty ? 'is-empty' : ''}">`;
                if (isChord) {
                    if (beat.annotation) html += `<div class="beat-ann">${escapeHtml(beat.annotation)}</div>`;
                    const sup = beat.superscript ? `<sup style="color:${fcSup}">${escapeHtml(beat.superscript)}</sup>` : '';
                    html += `<div class="beat-func" style="color:${fcText}">${escapeHtml(beat.function)}${sup}</div>`;
                    const notes = beat.notes ? beat.notes.split(/\s+/).filter(n => n) : [];
                    const hiStrings = beat.highlighted_notes ? String(beat.highlighted_notes).split(',').map(x => x.trim()) : [];
                    const hiCol = beat.highlight_color || '#DC2626';
                    const nHtml = notes.map((n, ni) => {
                        const isHi = hiStrings.includes(n);
                        return `<span class="beat-note${isHi ? ' hi' : ''}" style="${isHi ? 'color:' + hiCol : ''}">${escapeHtml(n)}</span>`;
                    }).join(' ');
                    html += `<div class="beat-notes-row">${nHtml}</div>`;
                    html += `<div class="beat-bar" style="background:${fcBar}"></div>`;
                    if (beat.root_annotation) html += `<div style="font-size:9px;color:#64748b;margin-top:2px;letter-spacing:.3px;">${escapeHtml(beat.root_annotation)}</div>`;
                } else if (isEmpty) {
                    if (beat.annotation) html += `<div class="beat-ann">${escapeHtml(beat.annotation)}</div>`;
                    html += `<div class="beat-dash">–</div>`;
                }
                html += `</div>`; // close preview

                // Edit fields
                html += `<div class="beat-fields">`;
                html += `<select class="form-select form-select-sm bg-type-sel" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}">`;
                html += `<option value="chord" ${isChord ? 'selected' : ''}>Chord</option>`;
                html += `<option value="empty" ${isEmpty ? 'selected' : ''}>Empty</option>`;
                html += `<option value="pair">Pair</option>`;
                html += `</select>`;

                if (isChord) {
                    html += `<div class="d-flex gap-1 align-items-end" style="margin-top:4px">`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Func</div><select class="form-select form-select-sm bg-func-sel" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" style="width:55px">`;
                    html += `<option value="T" ${beat.function === 'T' ? 'selected' : ''}>T</option>`;
                    html += `<option value="S" ${beat.function === 'S' ? 'selected' : ''}>S</option>`;
                    html += `<option value="D" ${beat.function === 'D' ? 'selected' : ''}>D</option>`;
                    html += `<option value="_custom" ${!['T','S','D',''].includes(beat.function) ? 'selected' : ''}>Other</option>`;
                    html += `</select></div>`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">#</div><input type="text" class="form-control form-control-sm bg-super-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.superscript)}" placeholder="#" style="width:38px" title="Superscript"></div>`;
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px">Span</div><input type="number" min="1" max="16" class="form-control form-control-sm bg-span-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.span || 1}" style="width:42px" title="Span: how many beat positions this chord holds (e.g. 4 = held chord over 4 beats)"></div>`;
                    html += `</div>`;
                    if (!['T','S','D',''].includes(beat.function)) {
                        html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Custom Label</div><input type="text" class="form-control form-control-sm bg-func-custom-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.function)}" placeholder="Label"></div>`;
                    }
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Notes</div><input type="text" class="form-control form-control-sm bg-notes-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.notes)}" placeholder="1 3 5" title="Notes (space-separated)"></div>`;
                    
                    html += `<div class="bg-color-strip">`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" title="Write the note value to highlight, e.g. type 3 to highlight note 3">Hi Note</div><input type="text" class="form-control form-control-sm bg-hi-idx-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.highlighted_notes)}" placeholder="e.g. 3" style="width:46px;font-size:11px;border:1.5px solid #fca5a5;background:#fff7f7;" title="Type the note you want to highlight (e.g. 3). For multiple notes separate with comma (e.g. 1,3)"></div>`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" title="Func symbol color (e.g. X, T, D)">Fnc</div><span class="bg-swatch" title="Func color — right-click to type hex code" style="background:${beat.func_color || fcText}"><input type="color" class="bg-func-color-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.func_color || fcText}"></span></div>`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" title="Superscript color (e.g. £, #)">Sup</div><span class="bg-swatch" title="Superscript color — right-click to type hex code" style="background:${beat.sup_color || fcText}"><input type="color" class="bg-sup-color-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.sup_color || fcText}"></span></div>`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" style="color:#ef4444;" title="Color applied to the highlighted note">Hi ●</div><span class="bg-swatch" title="Highlighted note color — right-click to type hex code" style="background:${beat.highlight_color || '#DC2626'}"><input type="color" class="bg-hi-color-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.highlight_color || '#DC2626'}"></span></div>`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" title="Bottom bar line color">Bar</div><span class="bg-swatch" title="Bottom bar color — right-click to type hex code" style="background:${beat.bottom_bar_color || fcBar}"><input type="color" class="bg-bar-color-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.bottom_bar_color || fcBar}"></span></div>`;
                    html += `<div class="bg-color-item"><div class="bg-field-label" title="Faint background wash on whole card">Tint</div><span class="bg-swatch" title="Card tint — right-click hex, double-click to clear" style="background:${beat.bg_color || '#ffffff'}"><input type="color" class="bg-bg-color-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${beat.bg_color || '#ffffff'}"></span></div>`;
                    html += `</div>`;

                    
                    html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Root Label</div><input type="text" class="form-control form-control-sm bg-root-ann-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.root_annotation || '')}" placeholder="e.g. 1 = A\u266f" title="Root annotation — shown below this beat when Show Root is active"></div>`;
                }
                html += `<div><div style="font-size:9px;color:#aaa;margin-bottom:1px;margin-top:4px">Top Annotation</div><input type="text" class="form-control form-control-sm bg-ann-in" data-bg="${gridId}" data-row="${rowIdx}" data-idx="${i}" value="${escapeHtml(beat.annotation || '')}" placeholder="e.g. OLD, NEW" title="Annotation (e.g. OLD, NEW)"></div>`;
                html += `</div>`; // close fields
                html += `</div>`; // close beat-card
            });
            html += `</div>`; // close beat-grid-row
            html += `</div>`; // close beat-grid-row-container
        });

        $(`#grid_${gridId}`).html(html);
        serializeBeatGrid(gridId);
    }

    function serializeBeatGrid(gridId) {
        const grid = beatGrids[gridId];
        if (!grid) return;
        const title = $(`.bg-title[data-bg="${gridId}"]`).val() || '';
        const exampleTitle = $(`.bg-example-title[data-bg="${gridId}"]`).val() || '';
        const exampleDesc = $(`.bg-example-desc[data-bg="${gridId}"]`).val() || '';
        const tapToPlay = $(`.bg-tap-play[data-bg="${gridId}"]`).is(':checked');
        const showRoot = $(`.bg-show-root[data-bg="${gridId}"]`).is(':checked');
        const showReframeLabels = $(`.bg-reframe-labels[data-bg="${gridId}"]`).is(':checked');
        const colourNotes = $(`.bg-colour-notes[data-bg="${gridId}"]`).is(':checked');
        const playbackLabel = $(`.bg-playback[data-bg="${gridId}"]`).val() || '';

        const leadingFor = (world) => ({'T':'3','T#':'3','S':'6','S#':'6','D':'2','D#':'7','Db':'4'}[world] || '');
        const noteObjects = (notes, world) => {
            const leading = leadingFor(world);
            return (notes || '').split(/\s+/).filter(Boolean).map(number => ({
                number,
                leading: leading !== '' && String(number).replace(/[#b]$/, '') === leading,
                octave: 0
            }));
        };
        const rootObject = (rootText) => {
            const value = String(rootText || '').trim();
            if (!value) return { degree: null, pitch: null };
            if (value.includes('=')) {
                const parts = value.split('=');
                return { degree: parts[0].trim(), pitch: parts.slice(1).join('=').trim() };
            }
            return { degree: null, pitch: value };
        };
        const chordFunction = (chord, role = null) => {
            const world = chord.function || chord.world || 'T';
            const payload = { world, notes: noteObjects(chord.notes || '', world) };
            if (role) payload.reframe_role = role;
            return payload;
        };
        const maxSlots = Math.max(1, ...grid.rows.map(row => {
            if ((row.mode || 'cells') === 'held') {
                return Math.max(1, ...(row.segments || []).map(s => (parseInt(s.beat_to) || 0) + 1));
            }
            let slots = 0;
            (row.beats || []).forEach(beat => { slots += Math.max(1, parseInt(beat.span) || 1); });
            return slots;
        }));
        const wideSlots = new Set();
        grid.rows.forEach(row => {
            if ((row.mode || 'cells') !== 'cells') return;
            let slot = 1;
            (row.beats || []).forEach(beat => {
                if (beat.type === 'pair' || (parseInt(beat.span) || 1) > 1) wideSlots.add(slot);
                slot += Math.max(1, parseInt(beat.span) || 1);
            });
        });
        const beats = Array.from({ length: maxSlots }, (_, idx) => {
            const slot = idx + 1;
            const beat = {
                label: (maxSlots === 9 && slot === 9) || (maxSlots === 17 && slot === 17)
                    ? '1'
                    : String(((slot - 1) % 8) + 1),
                strong: slot === 1 || ((slot - 1) % 8) === 0,
            };
            if (wideSlots.has(slot)) beat.span = 2;
            return beat;
        });
        const canonicalRows = grid.rows.map(row => {
            if ((row.mode || 'cells') === 'held') {
                const heldRow = {
                    mode: 'held',
                    segments: (row.segments || []).map(segment => ({
                        world: segment.world || 'T',
                        notes: noteObjects(segment.notes || '', segment.world || 'T'),
                        beat_from: parseInt(segment.beat_from) || 0,
                        beat_to: parseInt(segment.beat_to) || 0,
                        weight: parseFloat(segment.weight) || 1,
                        root: rootObject(segment.root || ''),
                    }))
                };
                if (row.title && row.title.trim()) heldRow.label = row.title.trim();
                return heldRow;
            }

            let beatNumber = 1;
            const cells = (row.beats || []).map(beat => {
                const cell = { beat: beatNumber, functions: [] };
                if (beat.type === 'chord') {
                    cell.functions = [chordFunction(beat)];
                } else if (beat.type === 'pair') {
                    cell.functions = [chordFunction(beat.left || {}, 'old'), chordFunction(beat.right || {}, 'new')];
                    cell.reframe = {
                        variant: beat.variant || 'B',
                        roots: {
                            old: rootObject((beat.left || {}).root_annotation || ''),
                            new: rootObject((beat.right || {}).root_annotation || ''),
                        }
                    };
                }
                beatNumber += Math.max(1, parseInt(beat.span) || 1);
                return cell;
            });
            const rowPayload = { mode: 'cells', cells };
            if (row.title && row.title.trim()) rowPayload.label = row.title.trim();
            return rowPayload;
        });

        $(`#json_${gridId}`).val(JSON.stringify({
            type: 'sentence_block',
            id: '',
            label: title,
            beats,
            tap_to_play: tapToPlay,
            show_root_toggle: showRoot,
            show_reframe_labels: showReframeLabels,
            colour_notes: colourNotes,
            rows: canonicalRows
        }));
        return;

        const serializeChordSub = (chord) => {
            const notes = chord.notes ? chord.notes.split(/\s+/).filter(n => n) : [];
            const o = {
                function: chord.function || 'T',
                notes: notes,
                bottom_bar_color: chord.bottom_bar_color || FUNC_COLORS[chord.function] || '#2457E6'
            };
            if (chord.superscript)    o.superscript    = chord.superscript;
            if (chord.annotation)     o.annotation     = chord.annotation;
            if (chord.highlighted_notes) {
                const inputStrings = String(chord.highlighted_notes).split(',').map(x => x.trim()).filter(x => x);
                const idxs = [];
                inputStrings.forEach(str => {
                    let matchIdx = notes.indexOf(str);
                    if (matchIdx !== -1) idxs.push(matchIdx);
                    else if (!isNaN(parseInt(str))) idxs.push(parseInt(str));
                });
                if (idxs.length > 0) {
                    o.highlighted_notes = idxs.map(idx => ({ index: idx, color: chord.highlight_color || '#DC2626' }));
                }
            }
            // New variant fields
            if (chord.bg_color)        o.bg_color        = chord.bg_color;
            if (chord.root_annotation) o.root_annotation = chord.root_annotation;
            if (chord.func_color)      o.func_color      = chord.func_color;
            if (chord.sup_color)       o.sup_color       = chord.sup_color;
            return o;
        };

        const rows = grid.rows.map(row => {
            const rowBeats = row.beats.map(beat => {
                if (beat.type === 'pair') {
                    return { type: 'pair', left: serializeChordSub(beat.left), right: serializeChordSub(beat.right) };
                }
                if (beat.type === 'empty') {
                    const o = { type: 'empty' };
                    if (beat.annotation) o.annotation = beat.annotation;
                    return o;
                }
                // chord
                const notes = beat.notes ? beat.notes.split(/\s+/).filter(n => n) : [];
                const o = {
                    type: 'chord',
                    function: beat.function || 'T',
                    notes: notes,
                    bottom_bar_color: beat.bottom_bar_color || FUNC_COLORS[beat.function] || '#2457E6'
                };
                if (beat.superscript)    o.superscript    = beat.superscript;
                if (beat.annotation)     o.annotation     = beat.annotation;
                if (beat.highlighted_notes) {
                    const inputStrings = String(beat.highlighted_notes).split(',').map(x => x.trim()).filter(x => x);
                    const idxs = [];
                    inputStrings.forEach(str => {
                        let matchIdx = notes.indexOf(str);
                        if (matchIdx !== -1) idxs.push(matchIdx);
                        else if (!isNaN(parseInt(str))) idxs.push(parseInt(str));
                    });
                    if (idxs.length > 0) {
                        o.highlighted_notes = idxs.map(idx => ({ index: idx, color: beat.highlight_color || '#DC2626' }));
                    }
                }
                // New variant fields — only persist if meaningful
                if (beat.span && parseInt(beat.span) > 1) o.span = parseInt(beat.span);
                if (beat.bg_color)        o.bg_color        = beat.bg_color;
                if (beat.root_annotation) o.root_annotation = beat.root_annotation;
                if (beat.func_color)      o.func_color      = beat.func_color;
                if (beat.sup_color)       o.sup_color       = beat.sup_color;
                return o;
            });
            // Row title is optional — omit from JSON when blank so API doesn't expose empty strings
            const rowObj = { beats: rowBeats };
            if (row.title && row.title.trim()) rowObj.title = row.title.trim();
            return rowObj;
        });

        $(`#json_${gridId}`).val(JSON.stringify({
            title,
            label: title,
            example_title: exampleTitle,
            example_description: exampleDesc,
            tap_to_play: tapToPlay,
            show_root_toggle: showRoot,
            show_reframe_labels: showReframeLabels,
            colour_notes: colourNotes,
            playback_label: playbackLabel,
            rows
        }));
    }

    // ─── Beat Grid Event Handlers ─────────────────────────────────────────
    // Type change → re-render
    $(document).on('change', '.bg-type-sel', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        const v = $(this).val();
        if (v === 'pair') {
            beatGrids[g].rows[r].beats[i] = newPairBeat();
        } else if (v === 'chord') {
            beatGrids[g].rows[r].beats[i] = newChordBeat();
        } else if (v === 'empty') {
            beatGrids[g].rows[r].beats[i] = newEmptyBeat();
        }
        renderBeatGrid(g);
    });
    // Pair sub-beat: function change
    $(document).on('change', '.bg-pair-func', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        const v = $(this).val();
        if (v === '_custom') {
            beatGrids[g].rows[r].beats[i][side].function = 'X';
        } else {
            beatGrids[g].rows[r].beats[i][side].function = v;
            beatGrids[g].rows[r].beats[i][side].bottom_bar_color = FUNC_COLORS[v] || '#2457E6';
        }
        renderBeatGrid(g);
    });
    $(document).on('change', '.bg-pair-variant', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i].variant = $(this).val() === 'A' ? 'A' : 'B';
        serializeBeatGrid(g);
    });
    // Pair sub-beat: custom function text
    $(document).on('input', '.bg-pair-func-custom-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].function = $(this).val();
        serializeBeatGrid(g);
    });
    // Pair sub-beat: superscript
    $(document).on('input', '.bg-pair-super', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].superscript = $(this).val();
        serializeBeatGrid(g);
    });
    // Pair sub-beat: notes
    $(document).on('input', '.bg-pair-notes', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].notes = $(this).val();
        renderBeatGrid(g);
    });
    // Pair sub-beat: annotation
    $(document).on('input', '.bg-pair-ann', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].annotation = $(this).val();
        serializeBeatGrid(g);
    });
    // Pair sub-beat: bar color
    $(document).on('input', '.bg-pair-bar-color', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].bottom_bar_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Pair sub-beat: highlight indexes
    $(document).on('input', '.bg-pair-hi-idx-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].highlighted_notes = $(this).val();
        renderBeatGrid(g);
    });
    // Pair sub-beat: highlight color
    $(document).on('input', '.bg-pair-hi-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].highlight_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Pair sub-beat: func (text) color
    $(document).on('input', '.bg-pair-func-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].func_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Pair sub-beat: sup color
    $(document).on('input', '.bg-pair-sup-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].sup_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Title / Show Root / Playback Label changes just serialize
    $(document).on('input change', '.bg-title, .bg-example-title, .bg-example-desc, .bg-tap-play, .bg-show-root, .bg-reframe-labels, .bg-colour-notes, .bg-playback', function() {
        const g = $(this).data('bg');
        if (g && beatGrids[g]) serializeBeatGrid(g);
    });
    $(document).on('click', '.bg-add-held-row', function() {
        const g = $(this).data('bg');
        if (!beatGrids[g]) return;
        beatGrids[g].rows.push(newHeldRow());
        renderBeatGrid(g);
    });
    $(document).on('click', '.bg-held-add-segment', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        const segments = beatGrids[g].rows[r].segments || [];
        const from = segments.length ? (parseInt(segments[segments.length - 1].beat_to) || 0) + 1 : 0;
        segments.push(newHeldSegment('T', from, from, 1, '1 3 5', ''));
        beatGrids[g].rows[r].segments = segments;
        renderBeatGrid(g);
    });
    $(document).on('click', '.bg-held-del-segment', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), s = parseInt($(this).data('seg'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].segments.splice(s, 1);
        renderBeatGrid(g);
    });
    $(document).on('input change', '.bg-held-world, .bg-held-from, .bg-held-to, .bg-held-notes, .bg-held-weight, .bg-held-root', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), s = parseInt($(this).data('seg'));
        if (!beatGrids[g] || !beatGrids[g].rows[r] || !beatGrids[g].rows[r].segments[s]) return;
        const segment = beatGrids[g].rows[r].segments[s];
        if ($(this).hasClass('bg-held-world')) segment.world = $(this).val();
        if ($(this).hasClass('bg-held-from')) segment.beat_from = parseInt($(this).val()) || 0;
        if ($(this).hasClass('bg-held-to')) segment.beat_to = parseInt($(this).val()) || 0;
        if ($(this).hasClass('bg-held-notes')) segment.notes = $(this).val();
        if ($(this).hasClass('bg-held-weight')) segment.weight = parseFloat($(this).val()) || 1;
        if ($(this).hasClass('bg-held-root')) segment.root = $(this).val();
        serializeBeatGrid(g);
    });
    // Function change → re-render (updates preview color)
    $(document).on('change', '.bg-func-sel', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        const v = $(this).val();
        if (v === '_custom') {
            beatGrids[g].rows[r].beats[i].function = 'X';
        } else {
            beatGrids[g].rows[r].beats[i].function = v;
            beatGrids[g].rows[r].beats[i].bottom_bar_color = FUNC_COLORS[v] || '#2457E6';
        }
        renderBeatGrid(g);
    });
    // Custom function text
    $(document).on('input', '.bg-func-custom-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].function = $(this).val();
        serializeBeatGrid(g);
    });
    // Superscript
    $(document).on('input', '.bg-super-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].superscript = $(this).val();
        serializeBeatGrid(g);
    });
    // Notes input → live inline preview update
    $(document).on('input', '.bg-notes-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].notes = $(this).val();
        serializeBeatGrid(g);
        const card = $(this).closest('.beat-card');
        const notes = $(this).val().split(/\s+/).filter(function(n){ return n; });
        const beat = beatGrids[g].rows[r].beats[i];
        const hiStrings = beat.highlighted_notes ? String(beat.highlighted_notes).split(',').map(function(x){ return x.trim(); }) : [];
        const hiCol = beat.highlight_color || '#DC2626';
        card.find('.beat-notes-row').html(notes.map(function(n, ni) {
            const isHi = hiStrings.indexOf(n) !== -1;
            return '<span class="beat-note' + (isHi ? ' hi' : '') + '" style="' + (isHi ? 'color:' + hiCol : '') + '">' + escapeHtml(n) + '</span>';
        }).join(' '));
    });
    // Text (Func) color
    $(document).on('input', '.bg-func-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].func_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Sup color
    $(document).on('input', '.bg-sup-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].sup_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        renderBeatGrid(g);
    });
    // Hi Note → live inline preview update when admin types a note name
    $(document).on('input', '.bg-hi-idx-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].highlighted_notes = $(this).val();
        const beat = beatGrids[g].rows[r].beats[i];
        const notes = beat.notes ? beat.notes.split(/\s+/).filter(function(n){ return n; }) : [];
        const hiStrings = $(this).val() ? String($(this).val()).split(',').map(function(x){ return x.trim(); }) : [];
        const hiCol = beat.highlight_color || '#DC2626';
        $(this).closest('.beat-card').find('.beat-notes-row').html(
            notes.map(function(n, ni) {
                const isHi = hiStrings.indexOf(n) !== -1;
                return '<span class="beat-note' + (isHi ? ' hi' : '') + '" style="' + (isHi ? 'color:' + hiCol : '') + '">' + escapeHtml(n) + '</span>';
            }).join(' ')
        );
        serializeBeatGrid(g);
    });
    // Hi Col → instantly recolors highlighted note spans in the preview
    $(document).on('input', '.bg-hi-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        const newColor = $(this).val();
        beatGrids[g].rows[r].beats[i].highlight_color = newColor;
        $(this).closest('.bg-swatch').css('background', newColor);
        // Immediately update any already-highlighted note spans
        $(this).closest('.beat-card').find('.beat-notes-row .beat-note.hi').css('color', newColor);
        // If no hi spans yet (note not yet rendered as highlighted), rebuild notes row
        const beat = beatGrids[g].rows[r].beats[i];
        if (beat.highlighted_notes) {
            const notes = beat.notes ? beat.notes.split(/\s+/).filter(function(n){ return n; }) : [];
            const hiStrings = String(beat.highlighted_notes).split(',').map(function(x){ return x.trim(); });
            $(this).closest('.beat-card').find('.beat-notes-row').html(
                notes.map(function(n, ni) {
                    const isHi = hiStrings.indexOf(n) !== -1;
                    return '<span class="beat-note' + (isHi ? ' hi' : '') + '" style="' + (isHi ? 'color:' + newColor : '') + '">' + escapeHtml(n) + '</span>';
                }).join(' ')
            );
        }
        serializeBeatGrid(g);
    });
    // Bar color
    $(document).on('input', '.bg-bar-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].bottom_bar_color = $(this).val();
        $(this).parent().css('background', $(this).val());
        $(this).closest('.beat-card').find('.beat-bar').css('background', $(this).val());
        serializeBeatGrid(g);
    });
    // Annotation
    $(document).on('input', '.bg-ann-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].annotation = $(this).val();
        serializeBeatGrid(g);
    });
    // Title / Show Root / Playback Label changes → just serialize
    $(document).on('input change', '.bg-title, .bg-example-title, .bg-example-desc, .bg-tap-play, .bg-show-root, .bg-reframe-labels, .bg-colour-notes, .bg-playback', function() {
        const g = $(this).data('bg');
        if (g && beatGrids[g]) serializeBeatGrid(g);
    });
    // Add beat
    $(document).on('click', '.bg-add-beat', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats.push(newEmptyBeat());
        renderBeatGrid(g);
    });
    // Remove last beat
    $(document).on('click', '.bg-del-beat', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row'));
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats.length <= 1) return;
        beatGrids[g].rows[r].beats.pop();
        renderBeatGrid(g);
    });
    // Add row — title defaults to blank (optional per client spec)
    $(document).on('click', '.bg-add-row', function() {
        const g = $(this).data('bg');
        if (!beatGrids[g]) return;
        beatGrids[g].rows.push({
            title: '',
            mode: 'cells',
            beats: [newChordBeat(), newEmptyBeat(), newEmptyBeat(), newEmptyBeat()]
        });
        renderBeatGrid(g);
    });
    // Remove row
    $(document).on('click', '.bg-del-row', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row'));
        if (!beatGrids[g] || beatGrids[g].rows.length <= 1) return;
        beatGrids[g].rows.splice(r, 1);
        renderBeatGrid(g);
    });
    // Row title change — update opacity to reflect optional state
    $(document).on('input', '.bg-row-title', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].title = $(this).val();
        $(this).css('opacity', $(this).val() ? '1' : '0.45');
        serializeBeatGrid(g);
    });
    // ── New beat variant fields ─────────────────────────────────────────────
    $(document).on('input', '.bg-span-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].span = parseInt($(this).val()) || 1;
        
        // Smart live update of all beat numbers in this row (avoids focus loss)
        let currentNum = 1;
        const row = beatGrids[g].rows[r];
        const $rowContainer = $(this).closest('.beat-grid-row');
        
        row.beats.forEach((b, idx) => {
            const thisSpan = (b.type === 'chord' || b.type === 'pair') ? (parseInt(b.span) > 1 ? parseInt(b.span) : 1) : 1;
            const $num = $rowContainer.find(`.beat-card[data-idx="${idx}"]`).find('> .beat-num');
            if (thisSpan > 1) {
                $num.html(`${currentNum}<span style="font-size:8px;color:#94a3b8;margin-left:1px;">–${currentNum + thisSpan - 1}</span><span style="font-size:8px;color:#c7d2fe;margin-left:2px;">×${thisSpan}</span>`);
            } else {
                $num.html(currentNum);
            }
            currentNum += thisSpan;
        });
        
        serializeBeatGrid(g);
    });
    // Beat background tint — double-click to clear
    $(document).on('input', '.bg-bg-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        const val = $(this).val();
        beatGrids[g].rows[r].beats[i].bg_color = (val && val !== '#ffffff') ? val : '';
        const tint = beatGrids[g].rows[r].beats[i].bg_color;
        $(this).parent('.bg-swatch').css('background', tint || '#ffffff');
        $(this).closest('.beat-card').css('background', tint ? tint + '22' : '').css('border-color', tint ? tint + '88' : '');
        serializeBeatGrid(g);
    });
    $(document).on('dblclick', '.bg-bg-color-in', function(e) {
        e.preventDefault();
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].bg_color = '';
        $(this).val('#ffffff');
        $(this).parent('.bg-swatch').css('background', '#ffffff');
        $(this).closest('.beat-card').css('background', '').css('border-color', '');
        serializeBeatGrid(g);
    });
    // Root annotation (Show Root variant)
    $(document).on('input', '.bg-root-ann-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx'));
        if (!beatGrids[g] || !beatGrids[g].rows[r]) return;
        beatGrids[g].rows[r].beats[i].root_annotation = $(this).val();
        serializeBeatGrid(g);
    });
    // Pair sub-beat: background tint
    $(document).on('input', '.bg-pair-bg-color-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        const val = $(this).val();
        beatGrids[g].rows[r].beats[i][side].bg_color = (val && val !== '#ffffff') ? val : '';
        $(this).parent('.bg-swatch').css('background', beatGrids[g].rows[r].beats[i][side].bg_color || '#ffffff');
        serializeBeatGrid(g);
    });
    // Pair sub-beat: root annotation
    $(document).on('input', '.bg-pair-root-ann-in', function() {
        const g = $(this).data('bg'), r = parseInt($(this).data('row')), i = parseInt($(this).data('idx')), side = $(this).data('side');
        if (!beatGrids[g] || !beatGrids[g].rows[r] || beatGrids[g].rows[r].beats[i].type !== 'pair') return;
        beatGrids[g].rows[r].beats[i][side].root_annotation = $(this).val();
        serializeBeatGrid(g);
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
    /* ═══════════════════════════════════════════════════════════════════════
     * FNH ELEMENT BUILDERS — Init / Render / Serialize / Event Handlers
     * ═══════════════════════════════════════════════════════════════════════ */

    // ── template_form_table ──────────────────────────────────────────────
    function initTft(gridId, data) {
        fnhData[gridId] = {
            t_form_color: data.t_form_color || '#2457E6',
            t_sharp_form_color: data.t_sharp_form_color || '#E97B00',
            rows: Array.isArray(data.rows) && data.rows.length > 0
                ? data.rows.map(r => ({
                    template:         r.template         || '',
                    t_form:           r.t_form           || '',
                    t_sharp_form:     r.t_sharp_form     || '',
                    template_color:   r.template_color   || '',
                    t_form_color:     r.t_form_color     || '',
                    t_sharp_form_color: r.t_sharp_form_color || '',
                  }))
                : [{template:'', t_form:'', t_sharp_form:'', template_color:'', t_form_color:'', t_sharp_form_color:''}]
        };
        renderTft(gridId);
    }
    function renderTft(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '<table class="table table-bordered table-sm mb-0"><thead><tr><th>TEMPLATE COLOR</th><th>TEMPLATE</th><th>T FORM COLOR</th><th>T FORM</th><th>T# FORM COLOR</th><th>T# FORM</th></tr></thead><tbody>';
        d.rows.forEach((r, i) => {
            const tplBg   = r.template_color    ? ` style="background:${r.template_color}"` : '';
            const tfBg    = r.t_form_color      ? ` style="background:${r.t_form_color}"` : '';
            const tsfBg   = r.t_sharp_form_color? ` style="background:${r.t_sharp_form_color}"` : '';
            html += `<tr>
                <td style="text-align:center;vertical-align:middle">
                    <div class="d-flex flex-column align-items-center gap-1">
                        <input type="color" class="form-control form-control-color fnh-tft-tmpl-color" data-grid="${gridId}" data-r="${i}"
                            value="${r.template_color || '#ffffff'}" title="Template cell color (double-click to clear)" style="width:36px;height:28px;padding:2px;cursor:pointer">
                    </div>
                </td>
                <td${tplBg}>
                    <input type="text" class="form-control form-control-sm fnh-tft-tmpl" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.template)}" placeholder="Template name">
                </td>
                <td style="text-align:center;vertical-align:middle">
                    <div class="d-flex flex-column align-items-center gap-1">
                        <input type="color" class="form-control form-control-color fnh-tft-tf-color" data-grid="${gridId}" data-r="${i}"
                            value="${r.t_form_color || '#ffffff'}" title="T Form cell color (double-click to clear)" style="width:36px;height:28px;padding:2px;cursor:pointer">
                    </div>
                </td>
                <td${tfBg}>
                    <input type="text" class="form-control form-control-sm fnh-tft-tf" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.t_form)}" placeholder="T->S->D->D#" style="color:${d.t_form_color}">
                </td>
                <td style="text-align:center;vertical-align:middle">
                    <div class="d-flex flex-column align-items-center gap-1">
                        <input type="color" class="form-control form-control-color fnh-tft-tsf-color" data-grid="${gridId}" data-r="${i}"
                            value="${r.t_sharp_form_color || '#ffffff'}" title="T# Form cell color (double-click to clear)" style="width:36px;height:28px;padding:2px;cursor:pointer">
                    </div>
                </td>
                <td${tsfBg}>
                    <input type="text" class="form-control form-control-sm fnh-tft-tsf" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.t_sharp_form)}" placeholder="T#->S#->D->D#" style="color:${d.t_sharp_form_color}">
                </td>
            </tr>`;
        });
        html += '</tbody></table>';
        $(`#grid_${gridId}`).html(html);
        serializeTft(gridId);
    }
    function serializeTft(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        d.t_form_color = $(`.fnh-tft-t-color[data-grid="${gridId}"]`).val() || d.t_form_color;
        d.t_sharp_form_color = $(`.fnh-tft-ts-color[data-grid="${gridId}"]`).val() || d.t_sharp_form_color;
        // Read per-column row colors from pickers
        $(`.fnh-tft-tmpl-color[data-grid="${gridId}"]`).each(function() {
            const r = $(this).data('r');
            if (d.rows[r]) d.rows[r].template_color = $(this).val() !== '#ffffff' ? $(this).val() : '';
        });
        $(`.fnh-tft-tf-color[data-grid="${gridId}"]`).each(function() {
            const r = $(this).data('r');
            if (d.rows[r]) d.rows[r].t_form_color = $(this).val() !== '#ffffff' ? $(this).val() : '';
        });
        $(`.fnh-tft-tsf-color[data-grid="${gridId}"]`).each(function() {
            const r = $(this).data('r');
            if (d.rows[r]) d.rows[r].t_sharp_form_color = $(this).val() !== '#ffffff' ? $(this).val() : '';
        });
        $(`#json_${gridId}`).val(JSON.stringify(d));
    }
    $(document).on('input', '.fnh-tft-tmpl', function() {
        const g = $(this).data('grid'), r = $(this).data('r');
        if(fnhData[g]) { fnhData[g].rows[r].template = $(this).val(); serializeTft(g); }
    });
    $(document).on('input', '.fnh-tft-tf', function() {
        const g = $(this).data('grid'), r = $(this).data('r');
        if(fnhData[g]) { fnhData[g].rows[r].t_form = $(this).val(); serializeTft(g); }
    });
    $(document).on('input', '.fnh-tft-tsf', function() {
        const g = $(this).data('grid'), r = $(this).data('r');
        if(fnhData[g]) { fnhData[g].rows[r].t_sharp_form = $(this).val(); serializeTft(g); }
    });
    $(document).on('input', '.fnh-tft-t-color, .fnh-tft-ts-color', function() {
        const g = $(this).data('grid');
        if(fnhData[g]) { serializeTft(g); renderTft(g); }
    });
    $(document).on('input', '.fnh-tft-tmpl-color, .fnh-tft-tf-color, .fnh-tft-tsf-color', function() {
        const g = $(this).data('grid'), r = $(this).data('r');
        if(fnhData[g] && fnhData[g].rows[r]) {
            const cls = $(this).hasClass('fnh-tft-tmpl-color') ? 'template_color'
                       : $(this).hasClass('fnh-tft-tf-color')   ? 't_form_color'
                       : 't_sharp_form_color';
            const val = $(this).val();
            fnhData[g].rows[r][cls] = val !== '#ffffff' ? val : '';
            serializeTft(g);
            // Update adjacent cell background immediately
            const cell = $(this).closest('td').next('td');
            cell.css('background', fnhData[g].rows[r][cls] || '');
        }
    });
    // Double-click per-column row color to clear
    $(document).on('dblclick', '.fnh-tft-tmpl-color, .fnh-tft-tf-color, .fnh-tft-tsf-color', function(e) {
        e.preventDefault(); e.stopPropagation();
        const g = $(this).data('grid'), r = $(this).data('r');
        if(fnhData[g] && fnhData[g].rows[r]) {
            const cls = $(this).hasClass('fnh-tft-tmpl-color') ? 'template_color'
                       : $(this).hasClass('fnh-tft-tf-color')   ? 't_form_color'
                       : 't_sharp_form_color';
            fnhData[g].rows[r][cls] = '';
            $(this).val('#ffffff');
            $(this).closest('td').next('td').css('background', '');
            serializeTft(g);
        }
    });
    $(document).on('click', '.fnh-tft-del-row', function() {
        const g = $(this).data('grid');
        if(fnhData[g] && fnhData[g].rows.length > 1) { fnhData[g].rows.pop(); renderTft(g); }
    });

    // ── movement_quality_table ───────────────────────────────────────────
    function initMqt(gridId, data) {
        fnhData[gridId] = {
            rows: Array.isArray(data.rows) && data.rows.length > 0
                ? data.rows.map(r => ({movement: r.movement||'', movement_color: r.movement_color||'#16A34A', emotional_quality: r.emotional_quality||'', from_t: r.from_t||'', from_t_sharp: r.from_t_sharp||''}))
                : [{movement:'', movement_color:'#16A34A', emotional_quality:'', from_t:'', from_t_sharp:''}]
        };
        renderMqt(gridId);
    }
    function renderMqt(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '<table class="table table-bordered table-sm mb-0"><thead><tr><th style="width:20%">MOVEMENT</th><th>EMOTIONAL QUALITY</th><th>FROM T</th><th>FROM T#</th></tr></thead><tbody>';
        d.rows.forEach((r, i) => {
            html += `<tr>
                <td><div class="d-flex gap-1 align-items-center">
                    <input type="color" class="form-control form-control-color form-control-sm fnh-mqt-color" data-grid="${gridId}" data-r="${i}" value="${r.movement_color}" style="width:30px;height:30px;padding:1px">
                    <input type="text" class="form-control form-control-sm fnh-mqt-name" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.movement)}" placeholder="EXPANSION" style="color:${r.movement_color};font-weight:700">
                </div></td>
                <td><input type="text" class="form-control form-control-sm fnh-mqt-eq" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.emotional_quality)}" placeholder="Opening up, possibility"></td>
                <td><input type="text" class="form-control form-control-sm fnh-mqt-ft" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.from_t)}" placeholder="Introspective widening"></td>
                <td><input type="text" class="form-control form-control-sm fnh-mqt-fts" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.from_t_sharp)}" placeholder="Hopeful widening"></td>
            </tr>`;
        });
        html += '</tbody></table>';
        $(`#grid_${gridId}`).html(html);
        serializeMqt(gridId);
    }
    function serializeMqt(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        $(`#json_${gridId}`).val(JSON.stringify(d));
    }
    $(document).on('input', '.fnh-mqt-name', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].movement=$(this).val();serializeMqt(g);} });
    $(document).on('input', '.fnh-mqt-color', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].movement_color=$(this).val();renderMqt(g);} });
    $(document).on('input', '.fnh-mqt-eq', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].emotional_quality=$(this).val();serializeMqt(g);} });
    $(document).on('input', '.fnh-mqt-ft', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].from_t=$(this).val();serializeMqt(g);} });
    $(document).on('input', '.fnh-mqt-fts', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].from_t_sharp=$(this).val();serializeMqt(g);} });
    $(document).on('click', '.fnh-mqt-add-row', function() { const g=$(this).data('grid'); if(fnhData[g]){fnhData[g].rows.push({movement:'',movement_color:'#16A34A',emotional_quality:'',from_t:'',from_t_sharp:''});renderMqt(g);} });
    $(document).on('click', '.fnh-mqt-del-row', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].rows.length>1){fnhData[g].rows.pop();renderMqt(g);} });

    // ── centre_character_table ───────────────────────────────────────────
    function initCct(gridId, data) {
        fnhData[gridId] = {
            rows: Array.isArray(data.rows) && data.rows.length > 0
                ? data.rows.map(r => ({centre: r.centre||'', centre_color: r.centre_color||'#2457E6', character: r.character||'', what_home_feels_like: r.what_home_feels_like||''}))
                : [{centre:'', centre_color:'#2457E6', character:'', what_home_feels_like:''}]
        };
        renderCct(gridId);
    }
    function renderCct(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '<table class="table table-bordered table-sm mb-0"><thead><tr><th style="width:15%">CENTRE</th><th style="width:25%">CHARACTER</th><th>WHAT HOME FEELS LIKE</th></tr></thead><tbody>';
        d.rows.forEach((r, i) => {
            html += `<tr>
                <td><div class="d-flex gap-1 align-items-center">
                    <input type="color" class="form-control form-control-color form-control-sm fnh-cct-color" data-grid="${gridId}" data-r="${i}" value="${r.centre_color}" style="width:30px;height:30px;padding:1px">
                    <input type="text" class="form-control form-control-sm fnh-cct-name" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.centre)}" placeholder="T" style="color:${r.centre_color};font-weight:700">
                </div></td>
                <td><input type="text" class="form-control form-control-sm fnh-cct-char" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.character)}" placeholder="Deep, grounded"></td>
                <td><input type="text" class="form-control form-control-sm fnh-cct-home" data-grid="${gridId}" data-r="${i}" value="${escapeHtml(r.what_home_feels_like)}" placeholder="Resting in depth"></td>
            </tr>`;
        });
        html += '</tbody></table>';
        $(`#grid_${gridId}`).html(html);
        serializeCct(gridId);
    }
    function serializeCct(gridId) { const d=fnhData[gridId]; if(!d)return; $(`#json_${gridId}`).val(JSON.stringify(d)); }
    $(document).on('input', '.fnh-cct-name', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].centre=$(this).val();serializeCct(g);} });
    $(document).on('input', '.fnh-cct-color', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].centre_color=$(this).val();renderCct(g);} });
    $(document).on('input', '.fnh-cct-char', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].character=$(this).val();serializeCct(g);} });
    $(document).on('input', '.fnh-cct-home', function() { const g=$(this).data('grid'),r=$(this).data('r'); if(fnhData[g]){fnhData[g].rows[r].what_home_feels_like=$(this).val();serializeCct(g);} });
    $(document).on('click', '.fnh-cct-add-row', function() { const g=$(this).data('grid'); if(fnhData[g]){fnhData[g].rows.push({centre:'',centre_color:'#2457E6',character:'',what_home_feels_like:''});renderCct(g);} });
    $(document).on('click', '.fnh-cct-del-row', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].rows.length>1){fnhData[g].rows.pop();renderCct(g);} });

    // ── functional_flow ──────────────────────────────────────────────────
    function initFf(gridId, data) {
        fnhData[gridId] = {
            title: data.title || '',
            steps: Array.isArray(data.steps) && data.steps.length > 0
                ? data.steps.map(s => ({label: s.label||'', color: s.color||'#94A3B8'}))
                : [{label:'T#', color:'#DC2626'}]
        };
        renderFf(gridId);
    }
    function renderFf(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '';
        d.steps.forEach((s, i) => {
            if (i > 0) html += '<span class="text-muted fw-bold" style="font-size:18px">›</span>';
            html += `<div class="d-flex gap-1 align-items-center border rounded px-2 py-1">
                <input type="color" class="form-control form-control-color form-control-sm fnh-ff-color" data-grid="${gridId}" data-i="${i}" value="${s.color}" style="width:24px;height:24px;padding:0;border:0">
                <input type="text" class="form-control form-control-sm fnh-ff-label" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(s.label)}" placeholder="T#" style="width:60px;color:${s.color};font-weight:700">
            </div>`;
        });
        $(`#grid_${gridId}`).html(html);
        serializeFf(gridId);
    }
    function serializeFf(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        d.title = $(`.fnh-ff-title[data-grid="${gridId}"]`).val() || d.title;
        $(`#json_${gridId}`).val(JSON.stringify(d));
    }
    $(document).on('input', '.fnh-ff-label', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].steps[i].label=$(this).val();serializeFf(g);} });
    $(document).on('input', '.fnh-ff-color', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].steps[i].color=$(this).val();renderFf(g);} });
    $(document).on('input', '.fnh-ff-title', function() { const g=$(this).data('grid'); if(fnhData[g]) serializeFf(g); });
    $(document).on('click', '.fnh-ff-add-step', function() { const g=$(this).data('grid'); if(fnhData[g]){fnhData[g].steps.push({label:'',color:'#94A3B8'});renderFf(g);} });
    $(document).on('click', '.fnh-ff-del-step', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].steps.length>1){fnhData[g].steps.pop();renderFf(g);} });

    // ── exploring_section ────────────────────────────────────────────────
    function initEs(gridId, data) {
        fnhData[gridId] = {
            title: data.title || '',
            subtitle: data.subtitle || '',
            formulas: Array.isArray(data.formulas) && data.formulas.length > 0
                ? data.formulas.map(f => ({label: f.label||'', formula: f.formula||'', color: f.color||'#2457E6'}))
                : [{label:'T', formula:'', color:'#2457E6'}]
        };
        renderEs(gridId);
    }
    function renderEs(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '';
        d.formulas.forEach((f, i) => {
            html += `<div class="d-flex gap-2 align-items-center mb-2 border rounded p-2">
                <input type="color" class="form-control form-control-color form-control-sm fnh-es-color" data-grid="${gridId}" data-i="${i}" value="${f.color}" style="width:30px;height:30px;padding:1px">
                <input type="text" class="form-control form-control-sm fnh-es-label" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(f.label)}" placeholder="T" style="width:50px;font-weight:700;color:${f.color}">
                <span class="text-muted">:</span>
                <input type="text" class="form-control form-control-sm fnh-es-formula" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(f.formula)}" placeholder="T->S->D->(open)">
            </div>`;
        });
        $(`#grid_${gridId}`).html(html);
        serializeEs(gridId);
    }
    function serializeEs(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        d.title = $(`.fnh-es-title[data-grid="${gridId}"]`).val() || d.title;
        d.subtitle = $(`.fnh-es-subtitle[data-grid="${gridId}"]`).val() || d.subtitle;
        $(`#json_${gridId}`).val(JSON.stringify(d));
    }
    $(document).on('input', '.fnh-es-label', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].formulas[i].label=$(this).val();serializeEs(g);} });
    $(document).on('input', '.fnh-es-formula', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].formulas[i].formula=$(this).val();serializeEs(g);} });
    $(document).on('input', '.fnh-es-color', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].formulas[i].color=$(this).val();renderEs(g);} });
    $(document).on('input', '.fnh-es-title, .fnh-es-subtitle', function() { const g=$(this).data('grid'); if(fnhData[g]) serializeEs(g); });
    $(document).on('click', '.fnh-es-add', function() { const g=$(this).data('grid'); if(fnhData[g]){fnhData[g].formulas.push({label:'',formula:'',color:'#2457E6'});renderEs(g);} });
    $(document).on('click', '.fnh-es-del', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].formulas.length>1){fnhData[g].formulas.pop();renderEs(g);} });

    // ── centre_identity_card ─────────────────────────────────────────────
    function initCic(gridId, data) {
        fnhData[gridId] = {
            centres: Array.isArray(data.centres) && data.centres.length > 0
                ? data.centres.map(c => ({centre: c.centre||'', character: c.character||'', description: c.description||'', colour: c.colour||'#2457E6'}))
                : [{centre:'', character:'', description:'', colour:'#2457E6'}]
        };
        renderCic(gridId);
    }
    function renderCic(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '<div class="row g-2">';
        d.centres.forEach((c, i) => {
            html += `<div class="col-md-6">
                <div class="border rounded p-2 bg-white">
                    <div class="d-flex gap-1 align-items-center mb-1">
                        <input type="color" class="form-control form-control-color form-control-sm fnh-cic-color" data-grid="${gridId}" data-i="${i}" value="${c.colour}" style="width:28px;height:28px;padding:1px">
                        <input type="text" class="form-control form-control-sm fnh-cic-centre" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.centre)}" placeholder="T" style="font-weight:700;color:${c.colour}">
                    </div>
                    <input type="text" class="form-control form-control-sm mb-1 fnh-cic-char" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.character)}" placeholder="Deep, grounded">
                    <input type="text" class="form-control form-control-sm fnh-cic-desc" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.description)}" placeholder="Resting in depth">
                </div>
            </div>`;
        });
        html += '</div>';
        $(`#grid_${gridId}`).html(html);
        serializeCic(gridId);
    }
    function serializeCic(gridId) { const d=fnhData[gridId]; if(!d)return; $(`#json_${gridId}`).val(JSON.stringify(d)); }
    $(document).on('input', '.fnh-cic-centre', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].centres[i].centre=$(this).val();serializeCic(g);} });
    $(document).on('input', '.fnh-cic-char', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].centres[i].character=$(this).val();serializeCic(g);} });
    $(document).on('input', '.fnh-cic-desc', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].centres[i].description=$(this).val();serializeCic(g);} });
    $(document).on('input', '.fnh-cic-color', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].centres[i].colour=$(this).val();renderCic(g);} });
    $(document).on('click', '.fnh-cic-add', function() { const g=$(this).data('grid'); if(fnhData[g]){fnhData[g].centres.push({centre:'',character:'',description:'',colour:'#2457E6'});renderCic(g);} });
    $(document).on('click', '.fnh-cic-del', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].centres.length>1){fnhData[g].centres.pop();renderCic(g);} });

    // ── form_identity_card ───────────────────────────────────────────────
    function initFic(gridId, data) {
        fnhData[gridId] = {
            cards: Array.isArray(data.cards) && data.cards.length > 0
                ? data.cards.map(c => ({label: c.label||'', character: c.character||'', description: c.description||'', colour: c.colour||'#2457E6'}))
                : [{label:'', character:'', description:'', colour:'#2457E6'}]
        };
        renderFic(gridId);
    }
    function renderFic(gridId) {
        const d = fnhData[gridId]; if(!d) return;
        let html = '<div class="row g-2">';
        d.cards.forEach((c, i) => {
            html += `<div class="col-md-6">
                <div class="border rounded p-2 bg-white">
                    <div class="d-flex gap-1 align-items-center mb-1">
                        <input type="color" class="form-control form-control-color form-control-sm fnh-fic-color" data-grid="${gridId}" data-i="${i}" value="${c.colour}" style="width:28px;height:28px;padding:1px">
                        <input type="text" class="form-control form-control-sm fnh-fic-label" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.label)}" placeholder="T Form (Minor)" style="font-weight:700;color:${c.colour}">
                    </div>
                    <input type="text" class="form-control form-control-sm mb-1 fnh-fic-char" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.character)}" placeholder="Darker, introspective">
                    <input type="text" class="form-control form-control-sm fnh-fic-desc" data-grid="${gridId}" data-i="${i}" value="${escapeHtml(c.description)}" placeholder="Tension is closer to home">
                </div>
            </div>`;
        });
        html += '</div>';
        $(`#grid_${gridId}`).html(html);
        serializeFic(gridId);
    }
    function serializeFic(gridId) { const d=fnhData[gridId]; if(!d)return; $(`#json_${gridId}`).val(JSON.stringify(d)); }
    $(document).on('input', '.fnh-fic-label', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].cards[i].label=$(this).val();serializeFic(g);} });
    $(document).on('input', '.fnh-fic-char', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].cards[i].character=$(this).val();serializeFic(g);} });
    $(document).on('input', '.fnh-fic-desc', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].cards[i].description=$(this).val();serializeFic(g);} });
    $(document).on('input', '.fnh-fic-color', function() { const g=$(this).data('grid'),i=$(this).data('i'); if(fnhData[g]){fnhData[g].cards[i].colour=$(this).val();renderFic(g);} });
    $(document).on('click', '.fnh-fic-add', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].cards.length<2){fnhData[g].cards.push({label:'',character:'',description:'',colour:'#DC2626'});renderFic(g);} });
    $(document).on('click', '.fnh-fic-del', function() { const g=$(this).data('grid'); if(fnhData[g]&&fnhData[g].cards.length>1){fnhData[g].cards.pop();renderFic(g);} });

    // ── FNH Grid Initializer (routes pending grids to correct init function) ──
    function initFnhGrid(gridId, info) {
        switch(info.type) {
            case 'template_form_table': initTft(gridId, info.data); break;
            case 'movement_quality_table': initMqt(gridId, info.data); break;
            case 'centre_character_table': initCct(gridId, info.data); break;
            case 'functional_flow': initFf(gridId, info.data); break;
            case 'exploring_section': initEs(gridId, info.data); break;
            case 'centre_identity_card': initCic(gridId, info.data); break;
            case 'form_identity_card': initFic(gridId, info.data); break;
        }
    }

    /* ─── Init table/beat/fnh grids after element is added to DOM ───────── */
    function initPendingGrids() {
        const tblPending = window._pendingTableGrids || {};
        Object.keys(tblPending).forEach(function(tableId) {
            if ($(`#grid_${tableId}`).length && !tableGrids[tableId]) {
                const info = tblPending[tableId];
                initTableGrid(tableId, info.rows, info.data);
                delete tblPending[tableId];
            }
        });
        const bgPending = window._pendingBeatGrids || {};
        Object.keys(bgPending).forEach(function(gridId) {
            if ($(`#grid_${gridId}`).length && !beatGrids[gridId]) {
                initBeatGrid(gridId, bgPending[gridId]);
                delete bgPending[gridId];
            }
        });
        // FNH grids
        const fnhPending = window._pendingFnhGrids || {};
        Object.keys(fnhPending).forEach(function(gridId) {
            if ($(`#grid_${gridId}`).length && !fnhData[gridId]) {
                initFnhGrid(gridId, fnhPending[gridId]);
                delete fnhPending[gridId];
            }
        });
    }

    // Hook into addElement: after DOM insert, init any pending grids
    const _origAddElement = addElement;
    window.addElement = function() {
        _origAddElement.apply(this, arguments);
        setTimeout(initPendingGrids, 10);
    };

    // Init any grids from existing pages loaded on edit
    setTimeout(initPendingGrids, 100);

    // Initial category-based dropdown filter
    setTimeout(refreshElementTypeDropdowns, 150);

    // Context Menu for HEX code input on any swatch
    $(document).on('contextmenu', '.bg-swatch', function(e) {
        e.preventDefault();
        const input = $(this).find('input[type="color"]');
        if (input.length) {
            const newColor = prompt("Enter Hex Color (e.g., #FF0000):", input.val());
            if (newColor && /^#[0-9A-F]{6}$/i.test(newColor.trim())) {
                input.val(newColor.trim()).trigger('input');
            } else if (newColor !== null) {
                alert("Invalid hex color format! Please use the format #RRGGBB (e.g., #FF0000)");
            }
        }
    });

</script>
@endpush
