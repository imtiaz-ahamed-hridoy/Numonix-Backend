{{-- =========================  
     Booking Questions Form - Update
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-0 text-primary fw-semibold">Booking Question Configuration</h4>
        <small class="text-muted">Customer input, validation & pricing triggers</small>
    </div>

    <div class="card-body">

        {{-- ================= Personal Data ================= --}}
        <div class="form-check mb-3">
            <input type="hidden" name="booking_question[personalData]" value="0">
            <input class="form-check-input" type="checkbox" value="1"
                   name="booking_question[personalData]"
                   {{ old('booking_question.personalData', $booking_question->personalData ?? false) ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold">Personal Data</label>
        </div>

        {{-- ================= Question Code ================= --}}
        <div class="mb-3">
            <label class="form-label">Question Code</label>
            <input type="text" class="form-control"
                   name="booking_question[questionCode]"
                   value="{{ old('booking_question.questionCode', $booking_question->questionCode ?? '') }}"
                   placeholder="FULL_NAME, DOB, PASSPORT_NO">
        </div>

        {{-- ================= Label ================= --}}
        <div class="mb-3">
            <label class="form-label">Question Label</label>
            <textarea class="form-control" rows="2"
                      name="booking_question[label]"
                      placeholder="What is the customer being asked?">{{ old('booking_question.label', $booking_question->label ?? '') }}</textarea>
        </div>

        {{-- ================= Help ================= --}}
        <div class="mb-3">
            <label class="form-label">Help Text</label>
            <textarea class="form-control" rows="2"
                      name="booking_question[help]">{{ old('booking_question.help', $booking_question->help ?? '') }}</textarea>
        </div>

        {{-- ================= Placeholder ================= --}}
        <div class="mb-3">
            <label class="form-label">Placeholder</label>
            <input type="text" class="form-control"
                   name="booking_question[placeholder]"
                   value="{{ old('booking_question.placeholder', $booking_question->placeholder ?? '') }}">
        </div>

        {{-- ================= Required ================= --}}
        <div class="form-check mb-3">
            <input type="hidden" name="booking_question[required]" value="0">
            <input class="form-check-input" type="checkbox" value="1"
                   name="booking_question[required]"
                   {{ old('booking_question.required', $booking_question->required ?? false) ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold">Required</label>
        </div>

        {{-- ================= Data Type ================= --}}
        <div class="mb-3">
            <label class="form-label">Data Type</label>
            @php $dataTypeOld = old('booking_question.dataType', $booking_question->dataType ?? '') @endphp
            <select class="form-control" name="booking_question[dataType]">
                <option value="">Select</option>
                <option value="string" {{ $dataTypeOld==='string'?'selected':'' }}>Text</option>
                <option value="number" {{ $dataTypeOld==='number'?'selected':'' }}>Number</option>
                <option value="date" {{ $dataTypeOld==='date'?'selected':'' }}>Date</option>
                <option value="email" {{ $dataTypeOld==='email'?'selected':'' }}>Email</option>
                <option value="phone" {{ $dataTypeOld==='phone'?'selected':'' }}>Phone</option>
                <option value="boolean" {{ $dataTypeOld==='boolean'?'selected':'' }}>Yes / No</option>
            </select>
        </div>

        {{-- ================= Select Options ================= --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-check">
                    <input type="hidden" name="booking_question[selectFromOptions]" value="0">
                    <input class="form-check-input" type="checkbox" value="1"
                           id="selectFromOptions"
                           name="booking_question[selectFromOptions]"
                           {{ old('booking_question.selectFromOptions', $booking_question->selectFromOptions ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold">Select from Options</label>
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-check">
                    <input type="hidden" name="booking_question[selectMultiple]" value="0">
                    <input class="form-check-input" type="checkbox" value="1"
                           name="booking_question[selectMultiple]"
                           {{ old('booking_question.selectMultiple', $booking_question->selectMultiple ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold">Allow Multiple Selection</label>
                </div>
            </div>
        </div>

        {{-- ================= OPTIONS (KEY : VALUE) ================= --}}
        <div id="options_section" style="{{ old('booking_question.selectFromOptions', $booking_question->selectFromOptions ?? false) ? 'block' : 'none' }}">
            <h6 class="fw-semibold text-primary mb-2">Options (Key : Value)</h6>

            <div class="row g-2 mb-2">
                <div class="col-md-5">
                    <input type="text" id="option_key" class="form-control" placeholder="Key (adult)">
                </div>
                <div class="col-md-5">
                    <input type="text" id="option_value" class="form-control" placeholder="Value (Adult)">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-outline-primary w-100" id="add_option">Add</button>
                </div>
            </div>

            <ul class="list-group mb-3" id="options_list"></ul>

            <input type="hidden"
                   name="booking_question[options]"
                   id="options_json"
                   value='{{ old('booking_question.options', json_encode($booking_question->options ?? new stdClass())) }}'>
        </div>

        {{-- ================= FLAGS (KEY : VALUE) ================= --}}
        <h6 class="fw-semibold text-primary mt-4 mb-2">Flags (Key : Value)</h6>

        <div class="row g-2 mb-2">
            <div class="col-md-5">
                <input type="text" id="flag_key" class="form-control" placeholder="Key (minAge)">
            </div>
            <div class="col-md-5">
                <input type="text" id="flag_value" class="form-control" placeholder="Value (18)">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-primary w-100" id="add_flag">Add</button>
            </div>
        </div>

        <ul class="list-group mb-3" id="flags_list"></ul>

        <input type="hidden"
               name="booking_question[flags]"
               id="flags_json"
               value='{{ old('booking_question.flags', json_encode($booking_question->flags ?? new stdClass())) }}'>

        {{-- ================= Context & Triggers ================= --}}
        <div class="mb-3">
            <label class="form-label">Context</label>
            <input type="text" class="form-control"
                   name="booking_question[context]"
                   value="{{ old('booking_question.context', $booking_question->context ?? '') }}"
                   placeholder="booking / traveler">
        </div>

        <div class="mb-3">
            <label class="form-label">Pricing Category Trigger</label>
            <input type="text" class="form-control"
                   name="booking_question[pricingCategoryTriggerSelection]"
                   value="{{ old('booking_question.pricingCategoryTriggerSelection', $booking_question->pricingCategoryTriggerSelection ?? '') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">Rate Trigger</label>
            <input type="text" class="form-control"
                   name="booking_question[rateTriggerSelection]"
                   value="{{ old('booking_question.rateTriggerSelection', $booking_question->rateTriggerSelection ?? '') }}">
        </div>

        <div class="mb-3">
            <label class="form-label">Extra Trigger</label>
            <input type="text" class="form-control"
                   name="booking_question[extraTriggerSelection]"
                   value="{{ old('booking_question.extraTriggerSelection', $booking_question->extraTriggerSelection ?? '') }}">
        </div>

        {{-- ================= Required Before Departure ================= --}}
        <div class="form-check mt-3">
            <input type="hidden" name="booking_question[requiredBeforeDeparture]" value="0">
            <input class="form-check-input" type="checkbox" value="1"
                   name="booking_question[requiredBeforeDeparture]"
                   {{ old('booking_question.requiredBeforeDeparture', $booking_question->requiredBeforeDeparture ?? false) ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold">Required Before Departure</label>
        </div>

    </div>
</div>

@push('scripts')
<script>
(() => {

    /** ===== Toggle Options Section ===== */
    const selectFromOptions = document.getElementById('selectFromOptions');
    const optionsSection = document.getElementById('options_section');
    const toggleOptions = () => optionsSection.style.display = selectFromOptions.checked ? 'block' : 'none';
    selectFromOptions.addEventListener('change', toggleOptions);
    toggleOptions();

    /** ===== OPTIONS (Editable Object) ===== */
    let options = JSON.parse(document.getElementById('options_json').value || '{}');
    const optionsList = document.getElementById('options_list');

    const renderOptions = () => {
        optionsList.innerHTML = '';
        Object.entries(options).forEach(([k,v]) => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex align-items-center';

            const ks = document.createElement('span');
            ks.contentEditable = true;
            ks.innerText = k;
            ks.style.width = '40%';

            const vs = document.createElement('span');
            vs.contentEditable = true;
            vs.innerText = v;
            vs.className = 'ms-2 flex-grow-1';

            ks.onblur = () => {
                const nk = ks.innerText.trim();
                if (nk && nk !== k) { options[nk] = options[k]; delete options[k]; }
                syncOptions();
            };
            vs.onblur = () => { options[ks.innerText.trim()] = vs.innerText.trim(); syncOptions(); };

            const rm = document.createElement('button');
            rm.className = 'btn btn-danger btn-sm ms-2';
            rm.innerText = 'Remove';
            rm.onclick = () => { delete options[k]; syncOptions(); };

            li.append(ks, vs, rm);
            optionsList.appendChild(li);
        });
        document.getElementById('options_json').value = JSON.stringify(options);
    };

    const syncOptions = () => renderOptions();
    document.getElementById('add_option').onclick = e => {
        e.preventDefault();
        const k = option_key.value.trim();
        const v = option_value.value.trim();
        if (k && v) { options[k] = v; option_key.value=''; option_value.value=''; syncOptions(); }
    };
    renderOptions();

    /** ===== FLAGS (Editable Object) ===== */
    let flags = JSON.parse(document.getElementById('flags_json').value || '{}');
    const flagsList = document.getElementById('flags_list');

    const renderFlags = () => {
        flagsList.innerHTML = '';
        Object.entries(flags).forEach(([k,v]) => {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex align-items-center';

            const ks = document.createElement('span');
            ks.contentEditable = true;
            ks.innerText = k;
            ks.style.width = '40%';

            const vs = document.createElement('span');
            vs.contentEditable = true;
            vs.innerText = v;
            vs.className = 'ms-2 flex-grow-1';

            ks.onblur = () => {
                const nk = ks.innerText.trim();
                if (nk && nk !== k) { flags[nk] = flags[k]; delete flags[k]; }
                syncFlags();
            };
            vs.onblur = () => { flags[ks.innerText.trim()] = vs.innerText.trim(); syncFlags(); };

            const rm = document.createElement('button');
            rm.className = 'btn btn-danger btn-sm ms-2';
            rm.innerText = 'Remove';
            rm.onclick = () => { delete flags[k]; syncFlags(); };

            li.append(ks, vs, rm);
            flagsList.appendChild(li);
        });
        document.getElementById('flags_json').value = JSON.stringify(flags);
    };

    const syncFlags = () => renderFlags();
    document.getElementById('add_flag').onclick = e => {
        e.preventDefault();
        const k = flag_key.value.trim();
        const v = flag_value.value.trim();
        if (k && v) { flags[k] = v; flag_key.value=''; flag_value.value=''; syncFlags(); }
    };
    renderFlags();

})();
</script>
@endpush
