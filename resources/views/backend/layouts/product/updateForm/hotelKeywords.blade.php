{{-- =========================
     HOTEL KEYWORDS - Update Ready
     File: resources/views/components/hotel-keywords.blade.php
========================== --}}

<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-1 text-primary fw-semibold">Hotel Keywords</h4>
        <small class="text-muted">Select keywords for this hotel (includes newly created master keywords).</small>
    </div>

    <div class="card-body">
        {{-- Add Keyword --}}
        <div class="row g-2 align-items-end mb-3">
            <div class="col-md-8">
                <label class="form-label">Keyword</label>
                <select class="form-select" id="hotel_keyword_select">
                    <option value="">-- Select keyword --</option>
                    @foreach($allKeywords as $kw)
                        <option value="{{ $kw->name }}">{{ $kw->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="button" class="btn btn-primary w-100" id="add_hotel_keyword">
                    <i class="fas fa-plus me-1"></i> Add
                </button>
            </div>
        </div>

        <div class="alert alert-info" id="hotel_empty_alert" style="display: none;">
            <i class="fas fa-info-circle me-2"></i>
            Please add master keywords first to select them for this hotel.
        </div>

        {{-- Keywords Table --}}
        <div class="table-responsive" id="hotel_table_wrapper">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Keyword</th>
                        <th class="text-center" style="width: 120px;">Action</th>
                    </tr>
                </thead>
                <tbody id="hotel_keywords_table"></tbody>
            </table>
        </div>

        {{-- Hidden Input Payload --}}
        <input type="hidden" name="hotel_keywords" id="hotel_keywords_json" 
               value='{{ old("hotel_keywords", json_encode($hotel_keywords ?? [])) }}'>
    </div>
</div>

{{-- Styles --}}
<style>
.alert { margin-bottom: 1rem; }
.table tbody tr:hover { background-color: #f8f9fa; }
.btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
</style>

{{-- Production-ready JS --}}
<script>
(function() {
    'use strict';

    const hotelSelect = document.getElementById('hotel_keyword_select');
    const hotelAddBtn = document.getElementById('add_hotel_keyword');
    const hotelTable = document.getElementById('hotel_keywords_table');
    const hotelHidden = document.getElementById('hotel_keywords_json');
    const hotelEmptyAlert = document.getElementById('hotel_empty_alert');
    const hotelTableWrapper = document.getElementById('hotel_table_wrapper');

    let hotelKeywords = [];
    let masterKeywords = [];
    let existingKeywords = [];

    // Initialize existing keywords from select options
    hotelSelect.querySelectorAll('option:not([value=""])').forEach(opt => existingKeywords.push(opt.value));

    // Load pre-selected keywords
    try { hotelKeywords = JSON.parse(hotelHidden.value || '[]'); } 
    catch(e) { hotelKeywords = []; console.error('Error parsing hotel keywords:', e); }

    const escapeHtml = text => text.replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));

    const getAllAvailableKeywords = () => {
        const all = [...existingKeywords];
        masterKeywords.forEach(kw => { if(!all.includes(kw)) all.push(kw); });
        return all;
    };

    const updateHotelSelect = () => {
        const current = hotelSelect.value;
        hotelSelect.innerHTML = '<option value="">-- Select keyword --</option>';
        const allAvailable = getAllAvailableKeywords();

        if(!allAvailable.length){
            hotelEmptyAlert.style.display='block';
            hotelTableWrapper.style.display='none';
            hotelSelect.disabled = true;
        } else {
            hotelEmptyAlert.style.display='none';
            hotelTableWrapper.style.display='block';
            hotelSelect.disabled = false;
            allAvailable.forEach(kw => {
                const option = document.createElement('option');
                option.value = kw; option.textContent = kw;
                hotelSelect.appendChild(option);
            });
            if(current && allAvailable.includes(current)) hotelSelect.value = current;
        }
    };

    const renderHotelTable = () => {
        if(!hotelKeywords.length){
            hotelTable.innerHTML = `<tr class="text-center text-muted"><td colspan="2">No keywords selected yet</td></tr>`;
        } else {
            hotelTable.innerHTML = '';
            hotelKeywords.forEach((kw, index) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${escapeHtml(kw)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm remove-hotel-keyword" data-index="${index}">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </td>
                `;
                hotelTable.appendChild(tr);
            });
            hotelTable.querySelectorAll('.remove-hotel-keyword').forEach(btn => {
                btn.addEventListener('click', function() { removeHotelKeyword(parseInt(this.dataset.index)); });
            });
        }
        hotelHidden.value = JSON.stringify(hotelKeywords);
    };

    const addHotelKeyword = () => {
        const value = hotelSelect.value.trim();
        if(!value) return alert('Please select a keyword.');
        const allAvailable = getAllAvailableKeywords();
        if(!allAvailable.includes(value)) return alert('This keyword must be added to Master Keywords first.');
        if(hotelKeywords.includes(value)) return alert('This keyword has already been added.');
        hotelKeywords.push(value);
        hotelSelect.value = '';
        renderHotelTable();
    };

    const removeHotelKeyword = index => { hotelKeywords.splice(index,1); renderHotelTable(); };

    hotelAddBtn.addEventListener('click', addHotelKeyword);

    window.addEventListener('masterKeywordsUpdated', e => { masterKeywords = e.detail.keywords; updateHotelSelect(); });
    window.addEventListener('masterKeywordRemoved', e => {
        const removed = e.detail.keyword;
        const idx = hotelKeywords.indexOf(removed);
        if(idx>-1){ hotelKeywords.splice(idx,1); renderHotelTable(); }
        updateHotelSelect();
    });

    setTimeout(()=>{ // initialize
        const masterInput = document.getElementById('master_keywords_json');
        if(masterInput){
            try{ masterKeywords = JSON.parse(masterInput.value||'[]'); } catch(e){ console.error(e); }
        }
        updateHotelSelect(); renderHotelTable();
    },100);

})();
</script>
