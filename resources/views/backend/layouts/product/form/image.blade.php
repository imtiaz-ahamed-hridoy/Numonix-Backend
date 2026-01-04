{{-- =========================
     PRODUCT IMAGES UPLOAD - Traditional Upload
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-1 text-primary fw-semibold">Product Images</h4>
        <small class="text-muted">Upload original, large, and preview images (Max 10MB per image)</small>
    </div>
    <div class="card-body">

        {{-- Original Image --}}
        <div class="mb-3">
            <label class="form-label">Original Image <span class="text-danger">*</span></label>
            <input type="file" class="form-control @error('image[original]') is-invalid @enderror" 
                   id="original_input" name="image[original]" accept="image/*" >
            @error('image[original]')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="original_preview"></div>
        </div>

        {{-- Large Image --}}
        <div class="mb-3">
            <label class="form-label">Large Image <span class="text-muted">(Optional)</span></label>
            <input type="file" class="form-control @error('image[large]') is-invalid @enderror" 
                   id="large_input" name="image[large]" accept="image/*">
            @error('image[large]')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="large_preview"></div>
            <small class="text-muted">If not provided, original image will be used</small>
        </div>

        {{-- Preview Image --}}
        <div class="mb-3">
            <label class="form-label">Preview Image <span class="text-muted">(Optional)</span></label>
            <input type="file" class="form-control @error('image[preview]') is-invalid @enderror" 
                   id="preview_input" name="image[preview]" accept="image/*">
            @error('image[preview]')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="preview_preview"></div>
            <small class="text-muted">If not provided, original image will be used</small>
        </div>

    </div>
</div>

<style>
.image-preview { 
    width: 120px; 
    height: 120px; 
    object-fit: cover; 
    border-radius: 8px; 
    border: 2px solid #dee2e6;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.preview-wrapper { 
    position: relative; 
    display: inline-block; 
}
.btn-remove-preview {
    position: absolute;
    top: -10px; 
    right: -10px;
    width: 28px; 
    height: 28px;
    border: 2px solid #fff;
    border-radius: 50%;
    background: #dc3545; 
    color: #fff;
    font-size: 18px; 
    line-height: 1;
    cursor: pointer;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
    transition: all 0.2s ease;
}
.btn-remove-preview:hover {
    background: #c82333;
    transform: scale(1.1);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const imageTypes = ['original', 'large', 'preview'];

    // Show preview on file selection
    imageTypes.forEach(type => {
        const input = document.getElementById(`${type}_input`);
        const previewContainer = document.getElementById(`${type}_preview`);

        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (!file) {
                previewContainer.innerHTML = '';
                return;
            }

            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert('Please select a valid image file');
                input.value = '';
                previewContainer.innerHTML = '';
                return;
            }

            // Validate file size (max 10MB)
            const maxSize = 10 * 1024 * 1024; // 10MB
            if (file.size > maxSize) {
                alert('File size must not exceed 10MB. Selected file is ' + (file.size / 1024 / 1024).toFixed(2) + 'MB');
                input.value = '';
                previewContainer.innerHTML = '';
                return;
            }

            // Show preview
            showPreview(file, previewContainer, input);
        });
    });

    function showPreview(file, container, inputElement) {
        container.innerHTML = '';
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            const wrapper = document.createElement('div');
            wrapper.classList.add('preview-wrapper');

            const img = document.createElement('img');
            img.src = ev.target.result;
            img.classList.add('image-preview');
            img.alt = 'Image preview';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.classList.add('btn-remove-preview');
            removeBtn.innerHTML = '&times;';
            removeBtn.title = 'Remove image';
            removeBtn.addEventListener('click', () => {
                container.innerHTML = '';
                inputElement.value = '';
            });

            wrapper.appendChild(img);
            wrapper.appendChild(removeBtn);
            container.appendChild(wrapper);
        };
        
        reader.onerror = function() {
            alert('Error reading file');
            container.innerHTML = '';
            inputElement.value = '';
        };
        
        reader.readAsDataURL(file);
    }

    // Optional: Show loading state on form submit
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating Product...';
                
                // Re-enable if validation fails (browser-side)
                setTimeout(() => {
                    if (!form.checkValidity()) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                }, 100);
            }
        });
    }
});
</script>