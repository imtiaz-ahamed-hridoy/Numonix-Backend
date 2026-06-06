@extends('backend.app')

@section('title', 'Edit CMS Page')

@php
    $elementLabels = [
        // ── Structure / Layout ───────────────────────────────────────────
        'tab_group'        => '📑 Tab Group (Tab Divider)',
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
        'steps'            => 'Steps List',
        'faq_block'        => '❓ FAQ Question Cards',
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

    $initialSections = $page->sections->map(function ($section) {
        $content  = is_string($section->content)  ? json_decode($section->content,  true) : ($section->content  ?? []);
        $settings = is_string($section->settings) ? json_decode($section->settings, true) : ($section->settings ?? []);
        // Legacy: if settings had tab_name, convert to tab_group-compatible content
        return [
            'id'             => $section->id,
            'type'           => $section->type,
            'content'        => $content,
            'settings'       => $settings,
            'file_url'       => $content['file_url'] ?? null,
            'public_file_url'=> !empty($content['file_url']) ? url($content['file_url']) : null,
        ];
    })->values();
@endphp

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Page &mdash; {{ $page->title }}</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('cms.pages.index') }}">CMS Pages</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <form method="POST" action="{{ route('cms.pages.update', $page->id) }}" enctype="multipart/form-data" id="pageForm">
                @csrf

                {{-- Page Meta --}}
                <div class="card box-shadow-0 mb-4">
                    <div class="card-header">
                        <h4 class="card-title mb-0">📄 Page Details</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="fw-semibold">Title <span class="text-danger">*</span></label>
                                <input name="title" value="{{ old('title', $page->title) }}" class="form-control" placeholder="Page title" required />
                                @error('title') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="fw-semibold">Slug <span class="text-danger">*</span></label>
                                <input name="slug" value="{{ old('slug', $page->slug) }}" class="form-control" placeholder="URL slug (e.g. about)" required />
                                @error('slug') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-12 form-group">
                                <label class="fw-semibold">Subtitle</label>
                                <input name="subtitle" value="{{ old('subtitle', $page->subtitle) }}" class="form-control" placeholder="Short subtitle shown on the page" />
                            </div>
                            <div class="col-md-12 form-group form-check mb-0 ms-3">
                                <input type="checkbox" name="published" class="form-check-input" id="publishedCheck" {{ old('published', $page->published) ? 'checked' : '' }} />
                                <label class="form-check-label" for="publishedCheck">Published (visible via API)</label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Builder Help Banner --}}
                <div class="alert alert-info d-flex align-items-start gap-3 mb-3">
                    <span style="font-size:22px;">💡</span>
                    <div>
                        <strong>How to build a page:</strong>
                        Select an element type from the dropdown and click <strong>Add Section</strong>.
                        Use <strong>📑 Tab Group</strong> to create tab navigation — every element added <em>after</em> a Tab Group belongs to that tab until the next one.
                        Use the <strong>↑ ↓</strong> arrows to reorder, or <strong>✕ Remove</strong> to delete a section.
                    </div>
                </div>

                {{-- Sections Builder --}}
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h4 class="card-title mb-0">🧱 Sections Builder</h4>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            <select class="form-select w-auto" id="section-type">
                                @foreach($elementLabels as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary" id="addSectionBtn">+ Add Section</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="sectionsContainer"></div>
                        <div class="text-muted text-center py-5 d-none" id="emptyBuilderState">
                            <div style="font-size:48px;">📝</div>
                            <p class="mt-2">No sections yet. Select an element type above and click <strong>Add Section</strong> to start building.</p>
                        </div>
                    </div>
                </div>

                <div class="text-end mb-5">
                    <a href="{{ route('cms.pages.index') }}" class="btn btn-outline-secondary btn-lg me-2">Cancel</a>
                    <button type="submit" class="btn btn-success btn-lg">💾 Save Page</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const initialSections = @json($initialSections);
    const elementLabels   = @json($elementLabels);
    let sectionIndex = 0;

    // ─── Helpers ────────────────────────────────────────────────────────────
    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, c =>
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
            return [c.title || '', c.body || c.text || ''].join(' | ').trim();
        }).join('\n');
    }
    function refreshEmptyState() {
        $('#emptyBuilderState').toggleClass('d-none', $('.section-block').length > 0);
    }
    function updateOrder() {
        $('.section-block').each(function(i) { $(this).find('.section-order').val(i + 1); });
    }

    // ─── Type Badge Colors ───────────────────────────────────────────────────
    const typeColors = {
        tab_group: 'dark', section_label: 'secondary', divider: 'light',
        title: 'primary', subtitle: 'info', text: 'dark',
        rich_text: 'dark', highlight_text: 'warning', quote: 'secondary',
        bullet_list: 'success', checklist: 'success', card_list: 'warning',
        glossary_list: 'warning', steps: 'warning', faq_block: 'info',
        info_box: 'warning', key_insight: 'danger',
        table: 'info', sentence_visual: 'info',
        image: 'primary', transparent_image: 'primary', audio: 'primary', cycle_player: 'primary',
        button: 'danger', navigation: 'secondary', tabs: 'info',
        exercise: 'success', progress_check: 'success',
    };

    // ─── Common variant / accent / layout fields ─────────────────────────────
    function commonFields(sId, data) {
        return `
            <div class="row mt-3 pt-3 border-top">
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Variant <small class="text-muted fw-normal">(visual style)</small></label>
                    <select name="sections[${sId}][content][variant]" class="form-select">
                        ${['default','soft','outlined','accent','danger','success'].map(v =>
                            `<option value="${v}" ${data.variant===v?'selected':''}>${v}</option>`).join('')}
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Accent Color <small class="text-muted fw-normal">(hex)</small></label>
                    <input type="text" name="sections[${sId}][content][accent]" class="form-control"
                        value="${escapeHtml(data.accent)}" placeholder="#2457E6">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label fw-semibold">Layout Hint</label>
                    <select name="sections[${sId}][content][layout]" class="form-select">
                        ${['full','compact','top','bottom','left','right','center'].map(v =>
                            `<option value="${v}" ${data.layout===v?'selected':''}>${v}</option>`).join('')}
                    </select>
                </div>
            </div>`;
    }

    // ─── Element-specific fields ─────────────────────────────────────────────
    function elementFields(sId, type, data, element) {

        // ── TAB GROUP (standalone reusable tab-divider component) ────────────
        if (type === 'tab_group') {
            return `
                <div class="alert alert-secondary py-2 mb-3">
                    <strong>📑 Tab Group Divider</strong><br>
                    <small>All sections placed <em>after</em> this element (until the next Tab Group) belong to this tab.
                    The frontend will render them as a tab panel.</small>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Tab Name <span class="text-danger">*</span></label>
                        <input type="text" name="sections[${sId}][content][tab_name]"
                            class="form-control" value="${escapeHtml(data.tab_name)}"
                            placeholder="e.g. Welcome, Tier 2 Builder, Tips &amp; Tricks" required>
                        <small class="text-muted">This is the label shown on the tab button.</small>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Tab Heading <small class="text-muted fw-normal">(optional)</small></label>
                        <input type="text" name="sections[${sId}][content][heading]"
                            class="form-control" value="${escapeHtml(data.heading)}"
                            placeholder="e.g. Welcome to NumoniX">
                        <small class="text-muted">Shown as a heading inside the tab panel.</small>
                    </div>
                </div>`;
        }

        // ── DIVIDER ──────────────────────────────────────────────────────────
        if (type === 'divider') {
            return `<div class="alert alert-light py-2 text-muted mb-0">➖ Visual horizontal divider — no content required.</div>`;
        }

        // ── TEXT TYPES ───────────────────────────────────────────────────────
        if (['title','subtitle','section_label','text','rich_text','highlight_text'].includes(type)) {
            return `
                <label class="form-label fw-semibold">Text</label>
                <textarea name="sections[${sId}][content][text]" class="form-control mb-2"
                    rows="${['text','rich_text'].includes(type) ? 5 : 2}">${escapeHtml(data.text || data.raw)}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── QUOTE ────────────────────────────────────────────────────────────
        if (type === 'quote') {
            return `
                <label class="form-label fw-semibold">Quote Text</label>
                <textarea name="sections[${sId}][content][text]" class="form-control mb-2" rows="3">${escapeHtml(data.text)}</textarea>
                <label class="form-label fw-semibold">Attribution</label>
                <input type="text" name="sections[${sId}][content][attribution]"
                    class="form-control mb-2" value="${escapeHtml(data.attribution)}" placeholder="— Author Name">
                ${commonFields(sId, data)}`;
        }

        // ── INFO BOX / KEY INSIGHT ───────────────────────────────────────────
        if (['info_box','key_insight'].includes(type)) {
            return `
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label fw-semibold">Box Title</label>
                        <input type="text" name="sections[${sId}][content][title]"
                            class="form-control" value="${escapeHtml(data.title)}" placeholder="Remember, Tip…">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label fw-semibold">Body Text</label>
                        <textarea name="sections[${sId}][content][text]" class="form-control" rows="3">${escapeHtml(data.text)}</textarea>
                    </div>
                </div>
                ${commonFields(sId, data)}`;
        }

        // ── BULLET LIST / CHECKLIST / TABS ───────────────────────────────────
        if (['bullet_list','checklist','tabs'].includes(type)) {
            return `
                <label class="form-label fw-semibold">Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="sections[${sId}][content][items_text]" class="form-control mb-2" rows="6"
                    placeholder="First item&#10;Second item&#10;Third item">${escapeHtml(itemsToText(data.items))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── FAQ BLOCK ────────────────────────────────────────────────────────
        if (type === 'faq_block') {
            return `
                <div class="alert alert-info py-2 mb-3">
                    <strong>❓ FAQ Question Cards</strong><br>
                    <small>Displays active FAQs from the selected section/category in a responsive grid layout with expandable question cards.</small>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">FAQ Section Name <span class="text-danger">*</span></label>
                        <input type="text" name="sections[${sId}][content][section]"
                            class="form-control" value="${escapeHtml(data.section)}"
                            placeholder="e.g. Getting Started, Account, Billing">
                        <small class="text-muted">Enter the exact section name used in the FAQ admin panel. Leave empty to show all FAQs.</small>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label fw-semibold">Columns (Large)</label>
                        <select name="sections[${sId}][content][cols_lg]" class="form-select">
                            ${[1,2,3,4].map(v =>
                                `<option value="${v}" ${(data.cols_lg||'3')==v?'selected':''}>${v}</option>`).join('')}
                        </select>
                        <small class="text-muted">Desktop (≥992px)</small>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label fw-semibold">Columns (Medium)</label>
                        <select name="sections[${sId}][content][cols_md]" class="form-select">
                            ${[1,2,3,4].map(v =>
                                `<option value="${v}" ${(data.cols_md||'2')==v?'selected':''}>${v}</option>`).join('')}
                        </select>
                        <small class="text-muted">Tablet (≥768px)</small>
                    </div>
                </div>
                <label class="form-label fw-semibold">Max Items to Show</label>
                <input type="number" name="sections[${sId}][content][max_items]"
                    class="form-control w-25" value="${escapeHtml(data.max_items || '')}" min="1" max="50" placeholder="All">
                ${commonFields(sId, data)}`;
        }

        // ── CARD LIST ────────────────────────────────────────────────────────
        if (type === 'card_list') {
            return `
                <label class="form-label fw-semibold">Cards <small class="text-muted fw-normal">— Title | Body, one per line</small></label>
                <textarea name="sections[${sId}][content][cards_text]" class="form-control mb-2" rows="7"
                    placeholder="Card Title | Card body description&#10;Another Title | Another description">${escapeHtml(cardsToText(data.cards || data.items))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── GLOSSARY LIST (also handles legacy complete_glossary type silently) ──
        if (type === 'glossary_list') {
            return `
                <label class="form-label fw-semibold">Glossary Items <small class="text-muted fw-normal">— Term | Definition, one per line</small></label>
                <textarea name="sections[${sId}][content][terms_text]" class="form-control mb-2" rows="7"
                    placeholder="Term or Word | Its definition or explanation&#10;Another Term | Another definition">${escapeHtml(cardsToText(data.items))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── STEPS ────────────────────────────────────────────────────────────
        if (type === 'steps') {
            return `
                <label class="form-label fw-semibold">Steps <small class="text-muted fw-normal">— Title | Body, one step per line</small></label>
                <textarea name="sections[${sId}][content][cards_text]" class="form-control mb-2" rows="7"
                    placeholder="Step title | Step description&#10;Another step | Its description">${escapeHtml(cardsToText(data.items || data.steps || []))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── PROGRESS CHECK ───────────────────────────────────────────────────
        if (type === 'progress_check') {
            return `
                <label class="form-label fw-semibold">Checklist Items <small class="text-muted fw-normal">— one item per line</small></label>
                <textarea name="sections[${sId}][content][checks_text]" class="form-control mb-2" rows="6"
                    placeholder="I understand X&#10;I can do Y&#10;I know Z">${escapeHtml(itemsToText(data.items))}</textarea>
                <label class="form-label fw-semibold">Footer Text</label>
                <input type="text" name="sections[${sId}][content][footer]" class="form-control mb-2"
                    value="${escapeHtml(data.footer)}" placeholder="e.g. Check all to continue">
                ${commonFields(sId, data)}`;
        }

        // ── TABLE ────────────────────────────────────────────────────────────
        if (type === 'table') {
            return `
                <label class="form-label fw-semibold">Headers <small class="text-muted fw-normal">— separate with |</small></label>
                <input type="text" name="sections[${sId}][content][headers_text]"
                    class="form-control mb-2" value="${escapeHtml((data.headers||[]).join(' | '))}"
                    placeholder="Column A | Column B | Column C">
                <label class="form-label fw-semibold">Rows <small class="text-muted fw-normal">— one row per line, cells separated with |</small></label>
                <textarea name="sections[${sId}][content][rows_text]" class="form-control mb-2" rows="6"
                    placeholder="Row 1 A | Row 1 B | Row 1 C&#10;Row 2 A | Row 2 B | Row 2 C">${escapeHtml(tableRowsToText(data.rows))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── SENTENCE VISUAL ──────────────────────────────────────────────────
        if (type === 'sentence_visual') {
            const sentenceRows = data.sentence && Array.isArray(data.sentence.rows) ? data.sentence.rows : (data.rows || []);
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Visual Title</label>
                        <input type="text" name="sections[${sId}][content][title]"
                            class="form-control" value="${escapeHtml(data.title)}"
                            placeholder="Two cycles — sequential playback">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Playback Label</label>
                        <input type="text" name="sections[${sId}][content][playback_label]"
                            class="form-control" value="${escapeHtml(data.playback_label)}" placeholder="Play">
                    </div>
                </div>
                <label class="form-label fw-semibold">Grid Rows <small class="text-muted fw-normal">— one row per line, cells separated with |</small></label>
                <textarea name="sections[${sId}][content][sentence_rows_text]" class="form-control mb-2" rows="5"
                    placeholder="Label | 1 | 2 | 3 | 4&#10;Function | T | S | D | T&#10;Core | 3 | 6 | 5 | 3">${escapeHtml(tableRowsToText(sentenceRows))}</textarea>
                ${commonFields(sId, data)}`;
        }

        // ── MEDIA (Image / Transparent Image / Audio / Cycle Player) ─────────
        if (['image','transparent_image','audio','cycle_player'].includes(type)) {
            const accept  = ['audio','cycle_player'].includes(type) ? 'audio/*' : 'image/*';
            const current = element.public_file_url
                ? `<div class="mb-2"><a href="${element.public_file_url}" target="_blank">📎 View current file</a></div>`
                : '';
            return `
                ${current}
                <input type="hidden" name="sections[${sId}][existing_file_url]" value="${escapeHtml(element.file_url)}">
                <label class="form-label fw-semibold">Upload File</label>
                <input type="file" name="sections[${sId}][file]" class="form-control mb-2" accept="${accept}">
                <label class="form-label fw-semibold">Caption / Label</label>
                <input type="text" name="sections[${sId}][content][caption]"
                    class="form-control mb-2" value="${escapeHtml(data.caption || data.label)}" placeholder="Optional caption">
                <label class="form-label fw-semibold">Alt Text</label>
                <input type="text" name="sections[${sId}][content][alt]"
                    class="form-control mb-2" value="${escapeHtml(data.alt)}" placeholder="Accessibility alt text">
                ${commonFields(sId, data)}`;
        }

        // ── BUTTON ───────────────────────────────────────────────────────────
        if (type === 'button') {
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Button Text</label>
                        <input type="text" name="sections[${sId}][content][text]"
                            class="form-control" value="${escapeHtml(data.text)}" placeholder="Start Quiz, Learn More…">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Action / URL</label>
                        <input type="text" name="sections[${sId}][content][action]"
                            class="form-control" value="${escapeHtml(data.action)}" placeholder="next, quiz, /route">
                    </div>
                </div>
                ${commonFields(sId, data)}`;
        }

        // ── NAVIGATION ───────────────────────────────────────────────────────
        if (type === 'navigation') {
            return `
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Previous Label</label>
                        <input type="text" name="sections[${sId}][content][previous_label]"
                            class="form-control" value="${escapeHtml(data.previous_label)}" placeholder="← Previous">
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label fw-semibold">Next Label</label>
                        <input type="text" name="sections[${sId}][content][next_label]"
                            class="form-control" value="${escapeHtml(data.next_label)}" placeholder="Next →">
                    </div>
                </div>
                ${commonFields(sId, data)}`;
        }

        // ── EXERCISE ─────────────────────────────────────────────────────────
        if (type === 'exercise') {
            return `
                <label class="form-label fw-semibold">Instructions</label>
                <textarea name="sections[${sId}][content][text]" class="form-control mb-2" rows="3"
                    placeholder="Identify the function of the following…">${escapeHtml(data.text)}</textarea>
                <label class="form-label fw-semibold">Exercise Items <small class="text-muted fw-normal">— Label | Content, one per line</small></label>
                <textarea name="sections[${sId}][content][cards_text]" class="form-control mb-2" rows="5"
                    placeholder="a) | Core: 3&#10;b) | Core: 5">${escapeHtml(cardsToText(data.cards || data.items))}</textarea>
                ${commonFields(sId, data)}`;
        }


        // ── FALLBACK ─────────────────────────────────────────────────────────
        return commonFields(sId, data);
    }

    // ─── Add Section ─────────────────────────────────────────────────────────
    function addSection(selectedType = null, element = {}) {
        const type       = selectedType || $('#section-type').val();
        const sId        = sectionIndex++;
        const data       = element.content || {};
        const badgeColor = typeColors[type] || 'secondary';
        const isTabGroup = (type === 'tab_group');

        const sectionHtml = `
            <div class="border p-3 mb-3 section-block shadow-sm ${isTabGroup ? 'border-dark bg-light' : 'bg-white'}"
                 data-section-index="${sId}">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted" title="Use ↑ ↓ to reorder" style="font-size:18px;cursor:default;">&#9776;</span>
                        <span class="badge bg-${badgeColor}" style="font-size:10px;letter-spacing:.8px;text-transform:uppercase;">
                            ${elementLabels[type] || type}
                        </span>
                        <small class="text-muted">§${sId + 1}</small>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary move-up"   title="Move Up">↑</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary move-down" title="Move Down">↓</button>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-section" title="Remove">✕ Remove</button>
                    </div>
                </div>
                <input type="hidden" name="sections[${sId}][id]"    value="${element.id || ''}">
                <input type="hidden" name="sections[${sId}][type]"  value="${type}">
                <input type="hidden" name="sections[${sId}][order]" value="${sId + 1}" class="section-order">

                ${elementFields(sId, type, data, element)}
            </div>`;

        $('#sectionsContainer').append(sectionHtml);
        refreshEmptyState();
        updateOrder();
    }

    // ─── Event Handlers ───────────────────────────────────────────────────────
    $('#addSectionBtn').on('click', function () { addSection(); });

    $(document).on('click', '.remove-section', function () {
        $(this).closest('.section-block').remove();
        refreshEmptyState();
        updateOrder();
    });

    $(document).on('click', '.move-up', function () {
        const $block = $(this).closest('.section-block');
        const $prev  = $block.prev('.section-block');
        if ($prev.length) { $block.insertBefore($prev); updateOrder(); }
    });

    $(document).on('click', '.move-down', function () {
        const $block = $(this).closest('.section-block');
        const $next  = $block.next('.section-block');
        if ($next.length) { $block.insertAfter($next); updateOrder(); }
    });

    // ─── Boot: load existing sections ────────────────────────────────────────
    if (initialSections.length) {
        initialSections.forEach(section => addSection(section.type, section));
    }
    refreshEmptyState();
</script>
@endpush
