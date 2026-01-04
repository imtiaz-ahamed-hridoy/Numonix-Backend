{{-- =========================
       Barcode Type Details - Update
    ========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0 text-primary fw-semibold">Barcode Type Details</h4>
        <div class="form-check form-switch">
            <input type="hidden" name="use_existing_barcode" value="0">
            <input type="checkbox"  name="use_existing_barcode" id="use_existing_barcode"
                   value="1" {{ old('use_existing_barcode', $product->barcode_type_id ? 1 : 0) ? 'checked' : '' }}>
            <label for="use_existing_barcode" class="form-check-label mb-0">Use existing from Product</label>
        </div>
    </div>

    <div class="card-body">
        {{-- New Barcode Type Input --}}
        <div id="barcode_card_body" style="{{ old('use_existing_barcode', $product->barcode_type_id ? 1 : 0) ? 'display:none;' : '' }}">
            <div class="mb-3">
                <label for="barcode_type_name" class="form-label">Barcode Type Name</label>
                <input type="text" name="barcode_type[name]" id="barcode_type_name" class="form-control"
                       value="{{ old('barcode_type.name', $product->barcodeType?->name) }}"
                       placeholder="e.g. QR Code, EAN-13">
                @error('barcode_type.name')
                    <span class="text-danger">{{ $message }}</span>
                @enderror
            </div>
        </div>

        {{-- Existing Barcode Type Select --}}
        <div id="existing_barcode_select" style="{{ old('use_existing_barcode', $product->barcode_type_id ? 1 : 0) ? '' : 'display:none;' }}">
            <div class="mb-3">
                <label for="barcode_type_id" class="form-label">Select Existing Barcode Type</label>
                <select name="barcode_type_id" id="barcode_type_id" class="form-control">
                    <option value="">Select Barcode Type</option>
                    @foreach($barcodeTypes as $id => $name)
                        <option value="{{ $id }}"
                            {{ old('barcode_type_id', $product->barcode_type_id) == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
                @error('barcode_type_id')
                    <span class="text-danger">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('use_existing_barcode').addEventListener('change', function() {
    const isChecked = this.checked;
    document.getElementById('barcode_card_body').style.display = isChecked ? 'none' : '';
    document.getElementById('existing_barcode_select').style.display = isChecked ? '' : 'none';
});
</script>
@endpush
