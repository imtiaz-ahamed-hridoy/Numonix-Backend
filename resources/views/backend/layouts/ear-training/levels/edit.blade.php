@extends('backend.app')

@section('title', 'Edit Ear Training Level')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Ear Training Level</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('ear-training.levels.index') }}">Levels</a></li>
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
                        <div class="form-group">
                            <label for="level">Level</label>
                            <select name="level" id="level" class="form-control" required>
                                <option value="beginner" {{ $level->level == 'beginner' ? 'selected' : '' }}>Beginner</option>
                                <option value="intermediate" {{ $level->level == 'intermediate' ? 'selected' : '' }}>
                                    Intermediate</option>
                                <option value="advance" {{ $level->level == 'advance' ? 'selected' : '' }}>Advance</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="short_description">Short Description (Optional)</label>
                            <input type="text" name="short_description" id="short_description" class="form-control"
                                placeholder="Enter a short description for the level" maxlength="255"
                                value="{{ $level->short_description }}">
                        </div>
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea name="description" id="description" class="form-control"
                                rows="3">{{ $level->description }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="is_premium">Is Premium?</label>
                            <select name="is_premium" id="is_premium" class="form-control">
                                <option value="0" @selected(old('is_premium', $level->is_premium ?? 0) == 0)>No (Tier 1)</option>
                                <option value="1" @selected(old('is_premium', $level->is_premium ?? 0) == 1)>Yes (Premium)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="guest_access_override" class="form-label fw-semibold">Guest Access Override</label>
                            <select name="guest_access_override" id="guest_access_override" class="form-select form-control">
                                <option value="null" @selected(old('guest_access_override', var_export($level->is_guest_accessible, true)) === 'NULL')>🟢 Use Category Rule (Default)</option>
                                <option value="true" @selected(old('guest_access_override', var_export($level->is_guest_accessible, true)) === 'true')>🔵 Force Unlocked (Accessible to Guests)</option>
                                <option value="false" @selected(old('guest_access_override', var_export($level->is_guest_accessible, true)) === 'false')>🔴 Force Locked (Restrict Guests)</option>
                            </select>
                        </div>

                        {{-- ── Level Complete Screen Settings ──────────────────── --}}
                        <hr class="my-4">
                        <h5 class="fw-semibold mb-3">📱 Level Complete Screen <small class="text-muted fw-normal">(shown when user finishes all exercises in this level)</small></h5>

                        <div class="form-group">
                            <label for="completion_title">Completion Title</label>
                            <input type="text" name="completion_title" id="completion_title" class="form-control"
                                placeholder="e.g. Level complete" maxlength="255"
                                value="{{ old('completion_title', $level->completion_title ?? 'Level complete') }}">
                            <small class="text-muted">The heading shown on the completion screen (default: "Level complete")</small>
                        </div>

                        <div class="form-group">
                            <label for="completion_description_input">Completion Description Paragraphs</label>
                            <input type="hidden" name="completion_description" id="completionDescHidden"
                                value="{{ old('completion_description', $level->completion_description) }}">
                            <div class="border p-3 bg-light" style="overflow:hidden;">
                                <div id="completionDescList"></div>
                                <div id="completionDescEmpty" class="text-center text-muted py-3 mb-2" style="display:none;">
                                    <small>No paragraphs yet. Add your first one below.</small>
                                </div>
                                <div class="d-flex gap-2 mt-2">
                                    <textarea class="form-control" id="completionDescInput" rows="2"
                                        placeholder="Type a paragraph for the level complete screen and click Add" maxlength="1000"></textarea>
                                    <button type="button" class="btn btn-primary flex-shrink-0 align-self-end" id="addCompletionDescBtn" style="white-space:nowrap;">+ Add</button>
                                </div>
                            </div>
                            <small class="text-muted">Each paragraph appears as a separate text block on the Level Complete screen. Stored with | as separator.</small>
                        </div>

                        <div class="form-group">
                            <label for="motivational_quote">Motivational Quote</label>
                            <input type="text" name="motivational_quote" id="motivational_quote" class="form-control"
                                placeholder="e.g. Accuracy measures answers. Awareness measures growth." maxlength="500"
                                value="{{ old('motivational_quote', $level->motivational_quote) }}">
                            <small class="text-muted">Italic text shown at the bottom of the Level Complete screen</small>
                        </div>
                        <hr class="my-4">

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="published" {{ $level->status == 'published' ? 'selected' : '' }}>Published
                                </option>
                                <option value="draft" {{ $level->status == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Update Level</button>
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
    // ─── Completion Description List Builder ────────────────────────────────
    (function() {
        const SEP     = '|';
        const $list   = $('#completionDescList');
        const $empty  = $('#completionDescEmpty');
        const $input  = $('#completionDescInput');
        const $hidden = $('#completionDescHidden');
        const $addBtn = $('#addCompletionDescBtn');

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        function refreshEmpty() {
            const has = $list.children('.cd-item').length > 0;
            $empty.toggle(!has);
            $list.toggle(has);
        }

        function renumber() {
            $list.find('.cd-num').each(function(i) {
                $(this).text(i + 1);
            });
        }

        function syncHidden() {
            const items = [];
            $list.find('.cd-text').each(function() {
                items.push($(this).text().trim());
            });
            $hidden.val(items.join(SEP));
            refreshEmpty();
        }

        function addItem(text) {
            text = text.trim();
            if (!text) return;
            const num = $list.children('.cd-item').length + 1;
            const html = `
                <div class="cd-item bg-white border p-2 mb-2" style="display:flex;align-items:flex-start;gap:8px;overflow:hidden;">
                    <span class="cd-num flex-shrink-0 text-white bg-primary text-center" style="width:24px;height:24px;line-height:24px;font-size:11px;font-weight:600;margin-top:2px;">${num}</span>
                    <span class="cd-text" style="flex:1;min-width:0;word-wrap:break-word;overflow-wrap:anywhere;word-break:break-word;line-height:1.5;font-size:14px;">${escapeHtml(text)}</span>
                    <button type="button" class="remove-cd flex-shrink-0" title="Remove" style="background:none;border:1px solid #dc3545;color:#dc3545;border-radius:4px;width:24px;height:24px;line-height:22px;font-size:12px;cursor:pointer;padding:0;margin-top:2px;text-align:center;">&times;</button>
                </div>`;
            $list.append(html);
            syncHidden();
        }

        // Load existing
        const existing = ($hidden.val() || '').trim();
        if (existing) {
            existing.split(SEP).forEach(function(item) {
                if (item.trim()) addItem(item.trim());
            });
        }
        refreshEmpty();

        $addBtn.on('click', function() {
            addItem($input.val());
            $input.val('').focus();
        });

        $input.on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addItem($input.val());
                $input.val('').focus();
            }
        });

        $(document).on('click', '.remove-cd', function() {
            $(this).closest('.cd-item').remove();
            renumber();
            syncHidden();
        });
    })();
});
</script>
@endpush