{{-- =========================
     Product Form
========================== --}}
<div class="card mb-4">
    <div class="card-header">
        <h4 class="mb-0 text-primary fw-semibold">Product Details</h4>
    </div>

    <div class="card-body">
        {{-- Title --}}
        <div class="mb-3">
            <label class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" value="{{ old('title', $product->title ?? '') }}" required>
            @error('title')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Description --}}
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $product->description ?? '') }}</textarea>
            @error('description')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Thumbnail --}}
        <div class="mb-3">
            <label for="thumbnail" class="form-label">Thumbnail Image:</label>
            <input type="file" class="dropify @error('thumbnail') is-invalid @enderror"
                name="thumbnail" placeholder="thumbnail image" id="thumbnail">
            @error('thumbnail')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        {{-- Duration --}}
        <div class="mb-3">
            <label class="form-label">Duration</label>
            <input type="text" name="duration" class="form-control" value="{{ old('duration', $product->duration ?? '') }}">
            @error('duration')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Difficulty --}}
        <div class="mb-3">
            <label class="form-label">Difficulty</label>
            <select name="difficulty" class="form-select">
                @foreach(['EASY','MEDIUM','HARD'] as $level)
                    <option value="{{ $level }}" {{ old('difficulty', $product->difficulty ?? 'EASY') === $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
            @error('difficulty')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Pickup Service --}}
        <div class="mb-3">
            <label class="form-label">Pickup Service</label>
            <input type="text" name="pickup_service" class="form-control" value="{{ old('pickup_service', $product->pickup_service ?? '') }}">
            @error('pickup_service')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Private Tour --}}
        <div class="mb-3">
            <label class="form-label">Private Tour</label>
            <input type="text" name="private_tour" class="form-control" value="{{ old('private_tour', $product->private_tour ?? '') }}">
            @error('private_tour')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Published --}}
        <div class="form-check mb-3">
            <input type="hidden" name="published" value="0">
            <input type="checkbox" name="published" value="1" class="form-check-input" {{ old('published', $product->published ?? false) ? 'checked' : '' }}>
            <label class="form-check-label">Published</label>
            @error('published')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Slug --}}
        <div class="mb-3">
            <label class="form-label">Slug</label>
            <input type="text" name="slug" class="form-control" value="{{ old('slug', $product->slug ?? '') }}">
            @error('slug')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Review Rating --}}
        <div class="mb-3">
            <label class="form-label">Review Rating</label>
            <input type="number" name="reviewRating" class="form-control" value="{{ old('reviewRating', $product->reviewRating ?? '') }}" min="0" max="5">
            @error('reviewRating')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Activity Type --}}
        <div class="mb-3">
            <label class="form-label">Activity Type</label>
            <select name="activityType" class="form-select">
                @foreach(['TOUR','ACTIVITY'] as $type)
                    <option value="{{ $type }}" {{ old('activityType', $product->activityType ?? 'ACTIVITY') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
            @error('activityType')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Booking Type --}}
        <div class="mb-3">
            <label class="form-label">Booking Type</label>
            <select name="bookingType" class="form-select">
                @foreach(['PRIVATE','SHARED'] as $type)
                    <option value="{{ $type }}" {{ old('bookingType', $product->bookingType ?? 'SHARED') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
            @error('bookingType')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Cutoff Type & Reference --}}
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label class="form-label">Cutoff Type</label>
                <select name="cutoffType" class="form-select">
                    @foreach(['FIXED','RELATIVE'] as $type)
                        <option value="{{ $type }}" {{ old('cutoffType', $product->cutoffType ?? 'FIXED') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('cutoffType')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Cutoff Hour</label>
                <input type="number" name="cutoffReferenceHour" class="form-control" value="{{ old('cutoffReferenceHour', $product->cutoffReferenceHour ?? '') }}">
                @error('cutoffReferenceHour')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Cutoff Minute</label>
                <input type="number" name="cutoffReferenceMinute" class="form-control" value="{{ old('cutoffReferenceMinute', $product->cutoffReferenceMinute ?? '') }}">
                @error('cutoffReferenceMinute')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
        </div>

        {{-- Capacity --}}
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label">Capacity Type</label>
                <select name="capacityType" class="form-select">
                    @foreach(['FIXED','FLEXIBLE'] as $type)
                        <option value="{{ $type }}" {{ old('capacityType', $product->capacityType ?? 'FIXED') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
                @error('capacityType')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Pass Capacity</label>
                <input type="number" name="passCapacity" class="form-control" value="{{ old('passCapacity', $product->passCapacity ?? '') }}">
                @error('passCapacity')<span class="text-danger">{{ $message }}</span>@enderror
            </div>
        </div>

        {{-- Passes Available --}}
        <div class="mb-3">
            <label class="form-label">Passes Available</label>
            <input type="number" name="passesAvailable" class="form-control" value="{{ old('passesAvailable', $product->passesAvailable ?? '') }}">
            @error('passesAvailable')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Booleans --}}
        <div class="form-check mb-3">
            <input type="hidden" name="allowCustomizedBookings" value="0">
            <input type="checkbox" name="allowCustomizedBookings" value="1" class="form-check-input" {{ old('allowCustomizedBookings', $product->allowCustomizedBookings ?? false) ? 'checked' : '' }}>
            <label class="form-check-label">Allow Customized Bookings</label>
            @error('allowCustomizedBookings')<span class="text-danger">{{ $message }}</span>@enderror
        </div>
        <div class="form-check mb-3">
            <input type="hidden" name="passportRequired" value="0">
            <input type="checkbox" name="passportRequired" value="1" class="form-check-input" {{ old('passportRequired', $product->passportRequired ?? false) ? 'checked' : '' }}>
            <label class="form-check-label">Passport Required</label>
            @error('passportRequired')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- Status --}}
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                @foreach(['ACTIVE','INACTIVE'] as $status)
                    <option value="{{ $status }}" {{ old('status', $product->status ?? 'INACTIVE') === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
            @error('status')<span class="text-danger">{{ $message }}</span>@enderror
        </div>

        {{-- JSON Fields --}}
        @php
            $jsonFields = [
                'activityAttributes' => 'Activity Attributes',
                'highlights' => 'Highlights',
                'inclusions' => 'Inclusions',
                'exclusions' => 'Exclusions',
                'itinerary' => 'Itinerary'
            ];
        @endphp

        @foreach($jsonFields as $field => $label)
            <div class="mb-4">
                <label class="form-label">{{ $label }}</label>
                <div id="{{ $field }}Container">
                    @php
                        $items = old($field, isset($product->$field) ? $product->$field : '{}');
                        if(is_string($items)) {
                            $items = json_decode($items, true) ?? [];
                        }
                    @endphp
                    @if(count($items) > 0)
                        @foreach($items as $key => $value)
                            <div class="row g-2 mb-2 json-row">
                                <div class="col-md-5">
                                    <input type="text" class="form-control json-key" placeholder="Key" value="{{ $key }}">
                                </div>
                                <div class="col-md-5">
                                    <input type="text" class="form-control json-value" placeholder="Value" value="{{ $value }}">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger remove-row">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
                <button type="button" class="btn btn-success btn-sm mt-2 addFieldBtn" data-target="{{ $field }}Container">Add Field</button>
                <input type="hidden" name="{{ $field }}" id="{{ $field }}Json" value='{{ json_encode($items) }}'>
                @error($field)<span class="text-danger d-block mt-1">{{ $message }}</span>@enderror
            </div>
        @endforeach
    </div>
</div>

{{-- JS for JSON Fields --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    const updateJSON = (container, input) => {
        const data = {};
        container.querySelectorAll('.json-row').forEach(row => {
            const key = row.querySelector('.json-key').value.trim();
            const value = row.querySelector('.json-value').value.trim();
            if(key) data[key] = value;
        });
        input.value = JSON.stringify(data);
    };

    document.querySelectorAll('.addFieldBtn').forEach(btn => {
        btn.addEventListener('click', () => {
            const container = document.getElementById(btn.dataset.target);
            const hiddenInput = document.getElementById(btn.dataset.target.replace('Container', 'Json'));
            const div = document.createElement('div');
            div.classList.add('row','g-2','mb-2','json-row');
            div.innerHTML = `
                <div class="col-md-5"><input type="text" class="form-control json-key" placeholder="Key"></div>
                <div class="col-md-5"><input type="text" class="form-control json-value" placeholder="Value"></div>
                <div class="col-md-2"><button type="button" class="btn btn-danger remove-row">Remove</button></div>
            `;
            container.appendChild(div);
            
            // Add event listeners to new row
            div.querySelector('.remove-row').addEventListener('click', () => {
                div.remove();
                updateJSON(container, hiddenInput);
            });
            div.querySelectorAll('.json-key, .json-value').forEach(el => {
                el.addEventListener('input', () => updateJSON(container, hiddenInput));
            });
            
            // Update JSON immediately
            updateJSON(container, hiddenInput);
        });
    });

    // Add event listeners to existing rows
    document.querySelectorAll('.json-row').forEach(row => {
        const container = row.closest('[id$="Container"]');
        const hiddenInput = document.getElementById(container.id.replace('Container','Json'));
        
        row.querySelector('.remove-row').addEventListener('click', () => {
            row.remove();
            updateJSON(container, hiddenInput);
        });
        
        row.querySelectorAll('.json-key, .json-value').forEach(el => {
            el.addEventListener('input', () => updateJSON(container, hiddenInput));
        });
    });
});
</script>