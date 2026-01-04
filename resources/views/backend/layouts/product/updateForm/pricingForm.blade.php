{{-- =========================
     Simple Pricing Section - Production Ready
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="fw-semibold text-primary mb-1">Pricing Details</h4>
        <small class="text-muted">Enter keys (dot notation for nesting) and values (plain text, numbers, comma-separated for arrays).</small>
    </div>

    <div class="card-body">
        {{-- Default Currency --}}
        <div class="mb-3">
            <label class="form-label">Default Currency <span class="text-danger">*</span></label>
            <input type="text" name="price[defaultCurrency]" class="form-control"
                   value="{{ old('price.defaultCurrency', $price->defaultCurrency ?? 'USD') }}" maxlength="10" >
            @error('price.defaultCurrency')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Amount --}}
        <div class="mb-3">
            <label class="form-label">Amount <span class="text-danger">*</span></label>
            <input type="number" name="price[amount]" class="form-control" step="0.01"
                   value="{{ old('price.amount', $price->amount ?? 0) }}" min="0" >
            @error('price.amount')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Price Converted --}}
        <div class="form-check mb-3">
            <input type="hidden" name="price[isPriceConverted]" value="0">
            <input type="checkbox" name="price[isPriceConverted]" value="1" class="form-check-input"
                   {{ old('price.isPriceConverted', $price->isPriceConverted ?? false) ? 'checked' : '' }}>
            <label class="form-check-label">Price Converted</label>
            @error('price.isPriceConverted')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Validity --}}
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">From</label>
                <input type="date" name="price[from]" class="form-control"
                       value="{{ old('price.from', isset($price->from) ? date('Y-m-d', strtotime($price->from)) : '') }}">
                @error('price.from')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">To</label>
                <input type="date" name="price[to]" class="form-control"
                       value="{{ old('price.to', isset($price->to) ? date('Y-m-d', strtotime($price->to)) : '') }}">
                @error('price.to')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
        </div>

        {{-- Rates --}}
        <div class="mb-3">
            <label class="form-label">Rates</label>
            <div id="ratesContainer"></div>
            <button type="button" class="btn btn-success btn-sm mt-2" id="addRateBtn">Add Rate</button>
            <input type="hidden" name="price[rates]" id="ratesJson" 
                   value='{{ old('price.rates', isset($price->rates) ? json_encode($price->rates) : '[]') }}'>
            @error('price.rates')<span class="text-danger d-block mt-1">{{ $message }}</span>@enderror
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('ratesContainer');
    const hiddenInput = document.getElementById('ratesJson');

    const parseValue = (val) => {
        val = val.trim();
        if(val.includes(',')) return val.split(',').map(v => v.trim()); // comma → array
        if(!isNaN(val) && val !== '') return parseFloat(val); // number
        return val; // string
    };

    const updateJSON = () => {
        const data = {};
        container.querySelectorAll('.rate-row').forEach(row => {
            const key = row.querySelector('.rate-key').value.trim();
            const value = parseValue(row.querySelector('.rate-value').value);
            if(key) {
                key.split('.').reduce((acc, k, i, arr) => {
                    if(i === arr.length - 1) acc[k] = value;
                    else acc[k] = acc[k] || {};
                    return acc[k];
                }, data);
            }
        });
        hiddenInput.value = JSON.stringify(data, null, 2);
    };

    const addRow = (key='', value='') => {
        const div = document.createElement('div');
        div.classList.add('row','g-2','mb-2','rate-row');
        div.innerHTML = `
            <div class="col-md-5"><input type="text" class="form-control rate-key" placeholder="Key (dot notation)" value="${key}"></div>
            <div class="col-md-5"><input type="text" class="form-control rate-value" placeholder="Value (text, numbers, comma-separated)" value="${value}"></div>
            <div class="col-md-2"><button type="button" class="btn btn-danger remove-rate">Remove</button></div>
        `;
        container.appendChild(div);

        div.querySelector('.remove-rate').addEventListener('click', () => { div.remove(); updateJSON(); });
        div.querySelectorAll('.rate-key, .rate-value').forEach(el => el.addEventListener('input', updateJSON));
    };

    // Load existing rates from hidden input
    try {
        const existingRates = JSON.parse(hiddenInput.value || '[]');
        if(existingRates && typeof existingRates === 'object') {
            const flattenRates = (obj, prefix='') => {
                Object.entries(obj).forEach(([k,v]) => {
                    const key = prefix ? `${prefix}.${k}` : k;
                    if(v !== null && typeof v === 'object' && !Array.isArray(v)) flattenRates(v, key);
                    else addRow(key, Array.isArray(v) ? v.join(',') : v);
                });
            };
            flattenRates(existingRates);
        }
    } catch(e) { console.error('Failed to parse rates', e); }

    document.getElementById('addRateBtn').addEventListener('click', () => addRow());
});
</script>
