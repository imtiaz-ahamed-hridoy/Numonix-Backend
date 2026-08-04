@extends('backend.app')

@section('title', 'Edit Ear Training Level (Stage)')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Stage — {{ ucfirst($level->level) }}</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('ear-training.levels.index') }}">Stages</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('ear-training.levels.update', $level->id) }}" method="POST">
                        @csrf

                        {{-- ── Core Identity ──────────────────────────────────────── --}}
                        <h6 class="fw-semibold mb-3 text-uppercase text-muted" style="letter-spacing:.05em;">Core</h6>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="level">Stage</label>
                                <select name="level" id="level" class="form-control" required>
                                    <option value="beginner"     {{ $level->level == 'beginner'     ? 'selected' : '' }}>Beginner</option>
                                    <option value="intermediate" {{ $level->level == 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                                    <option value="advance"      {{ $level->level == 'advance'      ? 'selected' : '' }}>Advanced</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="sort_order">Sort Order</label>
                                <input type="number" name="sort_order" id="sort_order" class="form-control" min="0"
                                    value="{{ old('sort_order', $level->sort_order ?? 0) }}">
                                <small class="text-muted">Controls display order of stages</small>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="published" {{ $level->status == 'published' ? 'selected' : '' }}>Published</option>
                                    <option value="draft"     {{ $level->status == 'draft'     ? 'selected' : '' }}>Draft</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="short_description">Short Description (Subtitle)</label>
                            <input type="text" name="short_description" id="short_description" class="form-control"
                                maxlength="255" placeholder="e.g. Recognise core movements"
                                value="{{ old('short_description', $level->short_description) }}">
                        </div>
                        <div class="form-group">
                            <label for="description">Full Description</label>
                            <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $level->description) }}</textarea>
                        </div>

                        {{-- ── Stage Display (Automated Model) ───────────────────── --}}
                        <hr class="my-4">
                        <h6 class="fw-semibold mb-3 text-uppercase text-muted" style="letter-spacing:.05em;">🎨 Stage Display</h6>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="accent_colour">Accent Colour (HEX)</label>
                                <input type="text" name="accent_colour" id="accent_colour" class="form-control"
                                    maxlength="20" placeholder="#3B82F6"
                                    value="{{ old('accent_colour', $level->accent_colour) }}">
                                <small class="text-muted">Tint colour used for this stage's card on mobile</small>
                            </div>
                            <div class="col-md-8 form-group">
                                <label for="patterns_label">Patterns Label</label>
                                <input type="text" name="patterns_label" id="patterns_label" class="form-control"
                                    maxlength="255" placeholder="e.g. T-S-T, T-D-T, S-T-S"
                                    value="{{ old('patterns_label', $level->patterns_label) }}">
                                <small class="text-muted">Short pattern string shown below the stage name</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="next_stage_teaser">Next Stage Teaser</label>
                            <input type="text" name="next_stage_teaser" id="next_stage_teaser" class="form-control"
                                maxlength="255" placeholder="e.g. Identify mixed and extended motion"
                                value="{{ old('next_stage_teaser', $level->next_stage_teaser) }}">
                            <small class="text-muted">One-line preview shown when this stage is locked</small>
                        </div>

                        {{-- ── Unlock Chain ────────────────────────────────────────── --}}
                        <div class="form-group">
                            <label for="unlock_after_level_id">Unlock After Stage</label>
                            <select name="unlock_after_level_id" id="unlock_after_level_id" class="form-control">
                                <option value="">— None (always unlocked) —</option>
                                @foreach($allLevels as $other)
                                    <option value="{{ $other->id }}"
                                        {{ (int) old('unlock_after_level_id', $level->unlock_after_level_id) === $other->id ? 'selected' : '' }}>
                                        {{ ucfirst($other->level) }} (ID {{ $other->id }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">This stage will be locked until the selected stage has been passed</small>
                        </div>

                        {{-- ── Access Control ──────────────────────────────────────── --}}
                        <hr class="my-4">
                        <h6 class="fw-semibold mb-3 text-uppercase text-muted" style="letter-spacing:.05em;">🔐 Access Control</h6>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="is_premium">Is Premium?</label>
                                <select name="is_premium" id="is_premium" class="form-control">
                                    <option value="0" @selected(old('is_premium', $level->is_premium ?? 0) == 0)>No (Tier 1)</option>
                                    <option value="1" @selected(old('is_premium', $level->is_premium ?? 0) == 1)>Yes (Premium)</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="guest_access_override">Guest Access Override</label>
                                <select name="is_guest_accessible" id="guest_access_override" class="form-control">
                                    <option value="null"  @selected(old('is_guest_accessible', var_export($level->is_guest_accessible, true)) === 'NULL')>🟢 Use Category Rule (Default)</option>
                                    <option value="true"  @selected(old('is_guest_accessible', var_export($level->is_guest_accessible, true)) === 'true')>🔵 Force Unlocked (Accessible to Guests)</option>
                                    <option value="false" @selected(old('is_guest_accessible', var_export($level->is_guest_accessible, true)) === 'false')>🔴 Force Locked (Restrict Guests)</option>
                                </select>
                            </div>
                        </div>

                        {{-- ── Level Complete Screen ───────────────────────────────── --}}
                        <hr class="my-4">
                        <h6 class="fw-semibold mb-3 text-uppercase text-muted" style="letter-spacing:.05em;">📱 Level Complete Screen</h6>

                        <div class="form-group">
                            <label for="completion_title">Completion Title</label>
                            <input type="text" name="completion_title" id="completion_title" class="form-control"
                                maxlength="255" placeholder="e.g. Level complete"
                                value="{{ old('completion_title', $level->completion_title ?? 'Level complete') }}">
                        </div>
                        <div class="form-group">
                            <label for="completion_description_input">Completion Description Paragraphs</label>
                            <input type="hidden" name="completion_description" id="completionDescHidden"
                                value="{{ old('completion_description', $level->completion_description) }}">
                            <div class="border p-3 bg-light" style="overflow:hidden;">
                                <div id="completionDescList"></div>
                                <div id="completionDescEmpty" class="text-center text-muted py-3 mb-2" style="display:none;">
                                    <small>No paragraphs yet.</small>
                                </div>
                                <div class="d-flex gap-2 mt-2">
                                    <textarea class="form-control" id="completionDescInput" rows="2"
                                        placeholder="Type a paragraph and click Add" maxlength="1000"></textarea>
                                    <button type="button" class="btn btn-primary flex-shrink-0 align-self-end" id="addCompletionDescBtn" style="white-space:nowrap;">+ Add</button>
                                </div>
                            </div>
                            <small class="text-muted">Each paragraph stored with | as separator.</small>
                        </div>
                        <div class="form-group">
                            <label for="motivational_quote">Motivational Quote</label>
                            <input type="text" name="motivational_quote" id="motivational_quote" class="form-control"
                                maxlength="500" placeholder="e.g. Accuracy measures answers. Awareness measures growth."
                                value="{{ old('motivational_quote', $level->motivational_quote) }}">
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Update Stage</button>
                            <a href="{{ route('ear-training.levels.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(function() {
    (function() {
        const SEP     = '|';
        const $list   = $('#completionDescList');
        const $empty  = $('#completionDescEmpty');
        const $input  = $('#completionDescInput');
        const $hidden = $('#completionDescHidden');
        const $addBtn = $('#addCompletionDescBtn');

        function escapeHtml(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

        function refreshEmpty() { const has = $list.children('.cd-item').length > 0; $empty.toggle(!has); $list.toggle(has); }

        function renumber() { $list.find('.cd-num').each(function(i) { $(this).text(i + 1); }); }

        function syncHidden() {
            const items = [];
            $list.find('.cd-text').each(function() { items.push($(this).text().trim()); });
            $hidden.val(items.join(SEP));
            refreshEmpty();
        }

        function addItem(text) {
            text = text.trim();
            if (!text) return;
            const num = $list.children('.cd-item').length + 1;
            $list.append(`<div class="cd-item bg-white border p-2 mb-2" style="display:flex;align-items:flex-start;gap:8px;overflow:hidden;">
                <span class="cd-num flex-shrink-0 text-white bg-primary text-center" style="width:24px;height:24px;line-height:24px;font-size:11px;font-weight:600;margin-top:2px;">${num}</span>
                <span class="cd-text" style="flex:1;min-width:0;word-break:break-word;line-height:1.5;font-size:14px;">${escapeHtml(text)}</span>
                <button type="button" class="remove-cd flex-shrink-0" style="background:none;border:1px solid #dc3545;color:#dc3545;border-radius:4px;width:24px;height:24px;font-size:12px;cursor:pointer;padding:0;margin-top:2px;">×</button>
            </div>`);
            syncHidden();
        }

        const existing = ($hidden.val() || '').trim();
        if (existing) existing.split(SEP).forEach(function(item) { if (item.trim()) addItem(item.trim()); });
        refreshEmpty();

        $addBtn.on('click', function() { addItem($input.val()); $input.val('').focus(); });
        $input.on('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); addItem($input.val()); $input.val('').focus(); } });
        $(document).on('click', '.remove-cd', function() { $(this).closest('.cd-item').remove(); renumber(); syncHidden(); });
    })();
});
</script>
@endpush