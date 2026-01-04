{{-- =========================
     PRODUCT IMAGES UPLOAD - Create Page
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-1 text-primary fw-semibold">Product Images</h4>
        <small class="text-muted">Upload original, large, and preview images (Max 5MB per image)</small>
    </div>
    <div class="card-body">

        {{-- Original Image --}}
        <div class="mb-3">
            <label class="form-label">Original Image <span class="text-danger">*</span></label>
            <input type="file" class="form-control @error('original') is-invalid @enderror" 
                   id="original_input" name="original" accept="image/*" required>
            @error('original')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="original_preview"></div>
        </div>

        {{-- Large Image --}}
        <div class="mb-3">
            <label class="form-label">Large Image</label>
            <input type="file" class="form-control @error('large') is-invalid @enderror" 
                   id="large_input" name="large" accept="image/*">
            @error('large')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="large_preview"></div>
        </div>

        {{-- Preview Image --}}
        <div class="mb-3">
            <label class="form-label">Preview Image</label>
            <input type="file" class="form-control @error('preview') is-invalid @enderror" 
                   id="preview_input" name="preview" accept="image/*">
            @error('preview')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="mt-2" id="preview_preview"></div>
        </div>

        {{-- Upload Progress --}}
        <div id="upload_progress_container" style="display:none;">
            <div class="alert alert-info">
                <h5 class="mb-2">Uploading Images...</h5>
                <div id="progress_details"></div>
            </div>
        </div>

        {{-- Hidden inputs for storing temp_ids --}}
        <input type="hidden" name="original_temp_id" id="original_temp_id">
        <input type="hidden" name="large_temp_id" id="large_temp_id">
        <input type="hidden" name="preview_temp_id" id="preview_temp_id">

    </div>
</div>

<style>
.image-preview { 
    width: 100px; 
    height: 100px; 
    object-fit: cover; 
    border-radius: 4px; 
    border: 1px solid #dee2e6; 
}
.position-relative { 
    position: relative; 
    display: inline-block; 
}
.btn-remove-preview {
    position: absolute;
    top: -8px; 
    right: -8px;
    width: 24px; 
    height: 24px;
    border: none; 
    border-radius: 50%;
    background: #dc3545; 
    color: #fff;
    font-size: 16px; 
    line-height: 1;
    cursor: pointer;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}
.btn-remove-preview:hover {
    background: #c82333;
}
.upload-item-progress {
    margin-bottom: 15px;
}
.upload-item-progress .progress {
    height: 25px;
}
.upload-item-progress .progress-bar {
    line-height: 25px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const CHUNK_SIZE = 5 * 1024 * 1024; // 5MB chunks
    const imageTypes = ['original', 'large', 'preview'];
    const selectedFiles = {};

    // Show preview on file selection (but don't upload yet)
    imageTypes.forEach(type => {
        const input = document.getElementById(`${type}_input`);
        const previewContainer = document.getElementById(`${type}_preview`);

        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) {
                delete selectedFiles[type];
                return;
            }

            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert('Please select a valid image file');
                input.value = '';
                delete selectedFiles[type];
                return;
            }

            // Validate file size (max 50MB)
            if (file.size > 50 * 1024 * 1024) {
                alert('File size must not exceed 50MB');
                input.value = '';
                delete selectedFiles[type];
                return;
            }

            // Store file for later upload
            selectedFiles[type] = file;

            // Show preview
            showPreview(file, previewContainer, input, type);
        });
    });

    // Intercept form submission
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();

            // Check if original image is selected
            if (!selectedFiles['original']) {
                alert('Please select an original image');
                return;
            }

            // Disable submit button
            const submitBtn = form.querySelector('[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading...';

            // Show progress container
            const progressContainer = document.getElementById('upload_progress_container');
            const progressDetails = document.getElementById('progress_details');
            progressContainer.style.display = 'block';
            progressDetails.innerHTML = '';

            try {
                // Upload each selected image
                for (const type of imageTypes) {
                    if (selectedFiles[type]) {
                        await uploadFileInChunks(selectedFiles[type], type, progressDetails);
                    }
                }

                // All uploads complete, submit the form
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
                form.submit();

            } catch (error) {
                console.error('Upload error:', error);
                alert('Upload failed: ' + error.message);
                
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                progressContainer.style.display = 'none';
            }
        });
    }

    function showPreview(file, container, inputElement, type) {
        container.innerHTML = '';
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            const wrapper = document.createElement('div');
            wrapper.classList.add('position-relative');

            const img = document.createElement('img');
            img.src = ev.target.result;
            img.classList.add('image-preview');

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.classList.add('btn-remove-preview');
            removeBtn.innerHTML = '&times;';
            removeBtn.addEventListener('click', () => {
                wrapper.remove();
                inputElement.value = '';
                delete selectedFiles[type];
            });

            wrapper.appendChild(img);
            wrapper.appendChild(removeBtn);
            container.appendChild(wrapper);
        }
        reader.readAsDataURL(file);
    }

    async function uploadFileInChunks(file, type, progressDetails) {
        const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
        const tempId = generateUUID();
        let uploadedChunks = 0;

        // Create progress element for this file
        const progressItem = document.createElement('div');
        progressItem.className = 'upload-item-progress';
        progressItem.innerHTML = `
            <strong>${type.charAt(0).toUpperCase() + type.slice(1)} Image:</strong>
            <div class="progress mt-2">
                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                     role="progressbar" style="width: 0%">0%</div>
            </div>
            <small class="text-muted d-block mt-1">Uploading chunk 0 of ${totalChunks}</small>
        `;
        progressDetails.appendChild(progressItem);

        const progressBar = progressItem.querySelector('.progress-bar');
        const progressText = progressItem.querySelector('small');

        // Upload chunks sequentially
        for (let index = 0; index < totalChunks; index++) {
            const start = index * CHUNK_SIZE;
            const end = Math.min(start + CHUNK_SIZE, file.size);
            const chunk = file.slice(start, end);

            const formData = new FormData();
            formData.append('chunk', chunk);
            formData.append('index', index + 1);
            formData.append('total_chunks', totalChunks);
            formData.append('temp_id', tempId);
            formData.append('type', type);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

            const response = await fetch('{{ route("admin.products.upload-chunk") }}', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || `Upload failed for ${type} image`);
            }

            uploadedChunks = result.uploaded_chunks;
            const percentage = result.progress;

            progressBar.style.width = percentage + '%';
            progressBar.textContent = percentage + '%';
            progressText.textContent = `Uploaded chunk ${uploadedChunks} of ${totalChunks}`;

            if (result.is_completed) {
                document.getElementById(`${type}_temp_id`).value = tempId;
                progressBar.classList.remove('progress-bar-animated');
                progressBar.classList.add('bg-success');
                progressText.textContent = 'Upload completed!';
                break;
            }
        }
    }

    function generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }
});
</script>