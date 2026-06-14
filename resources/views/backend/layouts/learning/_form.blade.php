@php
    $categoryLabels = [
        'lesson'           => 'Lesson',
        'core_theory'      => 'Core Theory',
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
        'rich_text'        => 'Rich Text',
        'highlight_text'   => 'Highlight / Accent Text',
        'quote'            => 'Quote',
        // ── Lists & Cards ────────────────────────────────────────────────
        'bullet_list'      => 'Bullet List',
        'checklist'        => 'Checklist',
        'card_list'        => 'Card List (Title + Body)',
        'glossary_list'    => 'Glossary / Definition Cards',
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
        'cycle_player'     => 'Cycle Player',
        // ── Interactive ──────────────────────────────────────────────────
        'button'           => 'Button / CTA',
        'navigation'       => 'Prev / Next Navigation',
        'tabs'             => 'Inline Tabs',
        'exercise'         => 'Exercise Block',
        'progress_check'   => 'Understanding Check',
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

    // ─── Helpers ─────────────────────────────────────────────────────────────
    function escapeHtml(v) {
        return String(v || '').replace(/[&<>"']/g, c =>
            ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    }
    function itemsToText(items) {
        if (!Array.isArray(items)) return '';
        return items.map(i => typeof i === 'string' ? i : (i.text || '')).join('\n');
    }
    function tableRowsToText(rows) {
        if (!Array.isArray(rows)) return '';
        return rows.map(r => Array.isArray(r) ? r.join(' | ') : r).join('\n');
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
        rich_text:'dark', highlight_text:'warning', quote:'secondary',
        bullet_list:'success', checklist:'success', card_list:'warning',
        glossary_list:'warning', info_box:'warning', key_insight:'danger',
        table:'info', sentence_visual:'info',
        image:'primary', transparent_image:'primary', audio:'primary', cycle_player:'primary',
        button:'danger', navigation:'secondary', tabs:'info',
        exercise:'success', progress_check:'success',
    };

    // ─── Common variant / accent / layout fields ──────────────────────────────
    function commonFields(pId, eId, data) {
        return `
            <div class="row mt-3 pt-3 border-top">
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Variant <small class="text-muted fw-normal">(visual style)</small></label>
                    <select name="pages[${pId}][elements][${eId}][data][variant]" class="form-select">
                        ${['default','soft','outlined','accent','danger','success'].map(v =>
                            `<option value="${v}" ${data.variant===v?'selected':''}>${v}</option>`).join('')}
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Accent Color</label>
                    <input type="text" name="pages[${pId}][elements][${eId}][data][accent]"
                        class="form-control" value="${escapeHtml(data.accent)}" placeholder="#2457E6">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Layout Hint</label>
                    <select name="pages[${pId}][elements][${eId}][data][layout]" class="form-select">
                        ${['full','compact','top','bottom','left','right','center'].map(v =>
                            `<option value="${v}" ${data.layout===v?'selected':''}>${v}</option>`).join('')}
                    </select>
                </div>
            </div>`;
    }

    // ─── Element-specific fields ──────────────────────────────────────────────
    function elementFields(pId, eId, type, data, element) {

        if (type === 'divider') {
            return `<div class="alert alert-light py-2 text-muted mb-0">➖ Visual horizontal divider — no content required.</div>`;
        }

        if (['title','subtitle','section_label','text','rich_text','highlight_text'].includes(type)) {
            return `
                <label class="form-label fw-semibold">Text</label>
                <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control mb-2"
                    rows="${['text','rich_text'].includes(type)?5:2}">${escapeHtml(data.text)}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'quote') {
            return `
                <label class="form-label fw-semibold">Quote Text</label>
                <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control mb-2" rows="3">${escapeHtml(data.text)}</textarea>
                <label class="form-label fw-semibold">Attribution</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][attribution]"
                    class="form-control mb-2" value="${escapeHtml(data.attribution)}" placeholder="— Author Name">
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

        if (['bullet_list','checklist','tabs'].includes(type)) {
            return `
                <label class="form-label fw-semibold">Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][items_text]" class="form-control mb-2"
                    rows="6" placeholder="First item&#10;Second item">${escapeHtml(itemsToText(data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'card_list') {
            return `
                <label class="form-label fw-semibold">Cards <small class="text-muted fw-normal">— Title | Body, one per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][cards_text]" class="form-control mb-2"
                    rows="7" placeholder="Card Title | Card body description&#10;Another Title | Another description">${escapeHtml(cardsToText(data.cards||data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'glossary_list') {
            return `
                <label class="form-label fw-semibold">Glossary Items <small class="text-muted fw-normal">— Term | Definition, one per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][terms_text]" class="form-control mb-2"
                    rows="7" placeholder="Term | Its definition&#10;Another Term | Another definition">${escapeHtml(cardsToText(data.items))}</textarea>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'progress_check') {
            return `
                <label class="form-label fw-semibold">Checklist Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][checks_text]" class="form-control mb-2"
                    rows="6" placeholder="I understand X&#10;I can do Y">${escapeHtml(itemsToText(data.items))}</textarea>
                <label class="form-label fw-semibold">Footer Text</label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][footer]"
                    class="form-control mb-2" value="${escapeHtml(data.footer)}" placeholder="e.g. Check all to continue">
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'table') {
            return `
                <label class="form-label fw-semibold">Headers <small class="text-muted fw-normal">— separate with |</small></label>
                <input type="text" name="pages[${pId}][elements][${eId}][data][headers_text]"
                    class="form-control mb-2" value="${escapeHtml((data.headers||[]).join(' | '))}"
                    placeholder="Column A | Column B | Column C">
                <label class="form-label fw-semibold">Rows <small class="text-muted fw-normal">— one row per line, cells with |</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][rows_text]" class="form-control mb-2"
                    rows="6" placeholder="Row 1 A | Row 1 B&#10;Row 2 A | Row 2 B">${escapeHtml(tableRowsToText(data.rows))}</textarea>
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

        if (['image','transparent_image','audio','cycle_player'].includes(type)) {
            const accept  = ['audio','cycle_player'].includes(type) ? 'audio/*' : 'image/*';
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

        if (type === 'button') {
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Button Text</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][text]"
                            class="form-control" value="${escapeHtml(data.text)}" placeholder="Start Quiz, Learn More…">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Action / URL</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][action]"
                            class="form-control" value="${escapeHtml(data.action)}" placeholder="next, quiz, /route">
                    </div>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'navigation') {
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Previous Label</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][previous_label]"
                            class="form-control" value="${escapeHtml(data.previous_label)}" placeholder="← Previous">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Next Label</label>
                        <input type="text" name="pages[${pId}][elements][${eId}][data][next_label]"
                            class="form-control" value="${escapeHtml(data.next_label)}" placeholder="Next →">
                    </div>
                </div>
                ${commonFields(pId, eId, data)}`;
        }

        if (type === 'exercise') {
            return `
                <label class="form-label fw-semibold">Instructions</label>
                <textarea name="pages[${pId}][elements][${eId}][data][text]" class="form-control mb-2"
                    rows="3" placeholder="Identify the function of…">${escapeHtml(data.text)}</textarea>
                <label class="form-label fw-semibold">Items <small class="text-muted fw-normal">— Label | Content, one per line</small></label>
                <textarea name="pages[${pId}][elements][${eId}][data][cards_text]" class="form-control mb-2"
                    rows="5" placeholder="a) | Core: 3&#10;b) | Core: 5">${escapeHtml(cardsToText(data.cards||data.items))}</textarea>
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
</script>
@endpush
