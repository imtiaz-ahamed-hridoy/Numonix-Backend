{{--
    Question Type, Functions, Play Reference and Ask How It Closed, shared by the level create and
    edit forms. Expects $functionTokens (ladder order) and optionally $level.

    Everything here is visible when the page loads. The script at the bottom
    only hides or shows things, so with it not running the form is the old
    form plus these fields. Hiding never removes a field from the submission,
    except the Patterns fieldset, which is switched off only while Which
    Function is the selected type.
--}}
@php
    $savedLevel = $level ?? null;
    $hasOld = session()->hasOldInput();

    $selectedType = old('question_type', $savedLevel->question_type ?? 'which_flow');

    $selectedFunctions = $hasOld
        ? (array) old('functions', [])
        : (array) ($savedLevel->functions ?? []);

    $playReference = $hasOld
        ? (bool) old('play_reference')
        : (bool) ($savedLevel->play_reference ?? true);

    $askCloseDetail = $hasOld
        ? (bool) old('ask_close_detail')
        : (bool) ($savedLevel->ask_close_detail ?? false);

    // Ladder order: the simple tokens first, then the d# compounds.
    $simpleRow = array_values(array_filter($functionTokens, fn ($t) => ! str_starts_with($t, 'd#') || $t === 'd#'));
    $compoundRow = array_values(array_filter($functionTokens, fn ($t) => str_starts_with($t, 'd#') && $t !== 'd#'));
@endphp

<div class="row mb-3">
    <div class="col-md-6">
        <label class="form-label" for="question_type">Question Type</label>
        <select name="question_type" id="question_type" class="form-select">
            <option value="which_flow" {{ $selectedType === 'which_flow' ? 'selected' : '' }}>Which Flow</option>
            <option value="which_function" {{ $selectedType === 'which_function' ? 'selected' : '' }}>Which Function</option>
            <option value="arc_close" {{ $selectedType === 'arc_close' ? 'selected' : '' }}>Did it come home?</option>
        </select>
        @error('question_type') <span class="text-danger small">{{ $message }}</span> @enderror
    </div>
</div>

<div class="mb-3" data-function-only>
    <label class="form-label d-block">Functions (Answer Buttons)</label>
    @foreach ([$simpleRow, $compoundRow] as $row)
        <div class="mb-1">
            @foreach ($row as $token)
                @php $id = 'fn-' . $loop->parent->index . '-' . $loop->index; @endphp
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="functions[]" id="{{ $id }}"
                           value="{{ $token }}" {{ in_array($token, $selectedFunctions, true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="{{ $id }}">{{ $token }}</label>
                </div>
            @endforeach
        </div>
    @endforeach
    <small class="text-muted d-block mt-1">Tick at least 2. They are saved in the order shown here.</small>
    @error('functions') <span class="text-danger small d-block">{{ $message }}</span> @enderror
    @foreach ($errors->get('functions.*') as $messages)
        @foreach (array_unique($messages) as $message)
            <span class="text-danger small d-block">{{ $message }}</span>
        @endforeach
    @endforeach
</div>

<div class="mb-4" data-function-only>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="play_reference" id="play_reference" value="1" {{ $playReference ? 'checked' : '' }}>
        <label class="form-check-label" for="play_reference">Play reference (Home · 1 = A)</label>
    </div>
    @error('play_reference') <span class="text-danger small">{{ $message }}</span> @enderror
</div>

<div class="mb-4" data-arc-only>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="ask_close_detail" id="ask_close_detail" value="1" {{ $askCloseDetail ? 'checked' : '' }}>
        <label class="form-check-label" for="ask_close_detail">Ask how it closed</label>
    </div>
    <small class="text-muted d-block">After Closed, Returned or Open, also ask Hard, Soft or Suspended. Set how each pattern ends in the Close box on its row.</small>
    @error('ask_close_detail') <span class="text-danger small">{{ $message }}</span> @enderror
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('question_type');
    if (!typeSelect) return;

    function show(el, visible) {
        el.style.display = visible ? '' : 'none';
    }

    // An arc pattern has one extra box at the end: the return on (1). Each
    // row also has a Close choice. Both only exist while Did it come home? is
    // selected: the extra box is added (marked data-arc-pad) when it is
    // selected and an empty one is taken away again when it is not, and the
    // Close choice is switched off, so it is not posted for any other type.
    // The pattern rows are built by the page's own script, which calls this
    // after adding a row.
    function syncArcRows() {
        const isArc = typeSelect.value === 'arc_close';
        const barInput = document.querySelector('input[name="bar_length"]');
        const bar = parseInt(barInput && barInput.value, 10) || 4;

        document.querySelectorAll('#function-patterns-container .pattern-row').forEach(function (row) {
            const cells = Array.from(row.querySelectorAll('input[type="text"]'));
            if (isArc) {
                for (let i = cells.length; i < bar + 1; i++) {
                    const last = cells[cells.length - 1];
                    const input = document.createElement('input');
                    input.type = 'text';
                    input.name = last ? last.name : 'function_patterns[0][]';
                    input.className = 'form-control me-2';
                    input.style.width = '100px';
                    input.dataset.arcPad = '1';
                    last.after(input);
                    cells.push(input);
                }
            } else {
                // Take away an empty box this script added; never one with a token in it.
                cells.filter(function (c) { return c.dataset.arcPad === '1' && c.value.trim() === ''; })
                    .forEach(function (c) { c.remove(); });
            }
            const boxes = Array.from(row.querySelectorAll('input[type="text"]'));
            boxes.forEach(function (c, i) {
                const isReturn = isArc && i === boxes.length - 1;
                c.placeholder = isReturn ? 'Return (1)' : 'Beat ' + (i + 1);
            });
            row.querySelectorAll('select[data-arc-close]').forEach(function (sel) {
                sel.disabled = !isArc;
                show(sel, isArc);
            });
        });
    }
    window.syncArcRows = syncArcRows;

    function applyQuestionType() {
        const isFunction = typeSelect.value === 'which_function';
        const isArc = typeSelect.value === 'arc_close';

        // Which Flow settings: hidden for Which Function. Their values are
        // still sent, so saving never blanks them.
        document.querySelectorAll('[data-flow-only]').forEach(function (el) { show(el, !isFunction); });
        // Which Function settings: shown only for Which Function.
        document.querySelectorAll('[data-function-only]').forEach(function (el) { show(el, isFunction); });

        // Did it come home? settings: shown only for that type.
        document.querySelectorAll('[data-arc-only]').forEach(function (el) { show(el, isArc); });
        syncArcRows();

        // Patterns are switched off only while Which Function is selected, and
        // back on whenever it is not. A disabled fieldset covers rows added later.
        const patterns = document.getElementById('patterns-fieldset');
        if (patterns) patterns.disabled = isFunction;
    }

    typeSelect.addEventListener('change', applyQuestionType);
    const barLengthInput = document.querySelector('input[name="bar_length"]');
    if (barLengthInput) barLengthInput.addEventListener('change', syncArcRows);
    applyQuestionType();
});
</script>
