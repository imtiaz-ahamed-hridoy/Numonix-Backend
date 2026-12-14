{{--
    Question Type, Functions and Play Reference, shared by the level create and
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('question_type');
    if (!typeSelect) return;

    function show(el, visible) {
        el.style.display = visible ? '' : 'none';
    }

    function applyQuestionType() {
        const isFunction = typeSelect.value === 'which_function';

        // Which Flow settings: hidden for Which Function. Their values are
        // still sent, so saving never blanks them.
        document.querySelectorAll('[data-flow-only]').forEach(function (el) { show(el, !isFunction); });
        // Which Function settings: shown only for Which Function.
        document.querySelectorAll('[data-function-only]').forEach(function (el) { show(el, isFunction); });

        // Patterns are switched off only while Which Function is selected, and
        // back on whenever it is not. A disabled fieldset covers rows added later.
        const patterns = document.getElementById('patterns-fieldset');
        if (patterns) patterns.disabled = isFunction;
    }

    typeSelect.addEventListener('change', applyQuestionType);
    applyQuestionType();
});
</script>
