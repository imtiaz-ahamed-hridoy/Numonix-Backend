{{-- =========================
     PRODUCT VIDEOS UPLOAD - ChunkFileUpload Compatible
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-1 text-primary fw-semibold">Product Videos</h4>
        <small class="text-muted">Upload multiple video files (mp4, mov, avi, mkv). Max 50MB per video.</small>
    </div>
    <div class="card-body">
        {{-- File input --}}
        <div class="mb-3">
            <label class="form-label">Select Video Files</label>
            <input type="file" class="form-control" id="videos_input" name="videos[]" accept="video/*" multiple>
            <small class="text-muted">You can select multiple videos at once</small>
        </div>

        {{-- Videos table --}}
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:80px;">Preview</th>
                        <th>File Name</th>
                        <th style="width:100px;">Size</th>
                        <th class="text-center" style="width:120px;">Action</th>
                    </tr>
                </thead>
                <tbody id="videos_table">
                    <tr class="text-center text-muted"><td colspan="4">No videos added yet</td></tr>
                </tbody>
            </table>
        </div>

        {{-- Hidden container to track removed existing videos --}}
        <div id="removed_videos_container"></div>

        {{-- Hidden input to send video data to controller --}}
        <input type="hidden" name="videos_data" id="videos_data_json" value='{{ old("videos_data", json_encode($product->videos ?? [])) }}'>
    </div>
</div>

<style>
.video-preview {
    width:60px; height:60px; object-fit:cover;
    border-radius:4px; border:1px solid #dee2e6;
    display:flex; align-items:center; justify-content:center;
    background:#f8f9fa;
}
.table tbody tr:hover { background-color:#f8f9fa; }
.btn-sm { padding:0.25rem 0.5rem; font-size:0.875rem; }
.card-header h4 { margin-bottom:0; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const videosInput = document.getElementById('videos_input'),
          videosTable = document.getElementById('videos_table'),
          removedContainer = document.getElementById('removed_videos_container'),
          videosDataJson = document.getElementById('videos_data_json');

    let uploadedVideos = [];

    // Load existing videos
    try { uploadedVideos = JSON.parse(videosDataJson.value || '[]'); } catch(e){ uploadedVideos = []; }

    const generateId = () => 'vid_' + Date.now() + '_' + Math.random().toString(36).substr(2,9);

    const formatFileSize = bytes => {
        const k=1024, sizes=['Bytes','KB','MB','GB'];
        if(bytes===0) return '0 Bytes';
        const i=Math.floor(Math.log(bytes)/Math.log(k));
        return Math.round(bytes/Math.pow(k,i)*100)/100+' '+sizes[i];
    };

    const renderVideosTable = () => {
        if(uploadedVideos.length===0){
            videosTable.innerHTML='<tr class="text-center text-muted"><td colspan="4">No videos added yet</td></tr>';
            videosDataJson.value = JSON.stringify(uploadedVideos);
            return;
        }

        videosTable.innerHTML='';
        uploadedVideos.forEach((video,index)=>{
            const tr = document.createElement('tr');
            const previewHtml = `<div class="video-preview"><i class="fas fa-video text-muted"></i></div>`;
            tr.innerHTML = `
                <td>${previewHtml}</td>
                <td>${video.fileName || video.sourceUrl || '-'}</td>
                <td>${video.size || '-'}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-video" data-index="${index}">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                </td>
            `;
            videosTable.appendChild(tr);
        });

        // Handle removals
        document.querySelectorAll('.remove-video').forEach(btn=>{
            btn.addEventListener('click',()=>{
                const idx = parseInt(btn.dataset.index);
                const removedVideo = uploadedVideos[idx];
                // If existing video, mark for removal
                if(removedVideo.id && !removedVideo.fileObj){
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'remove_videos[]';
                    hiddenInput.value = removedVideo.id;
                    removedContainer.appendChild(hiddenInput);
                }
                uploadedVideos.splice(idx,1);
                renderVideosTable();
            });
        });

        videosDataJson.value = JSON.stringify(uploadedVideos);
    };

    videosInput.addEventListener('change', e=>{
        Array.from(e.target.files).forEach(file=>{
            if(!file.type.startsWith('video/')){ alert(`Invalid file type: ${file.name}`); return; }
            uploadedVideos.push({
                id: generateId(),
                fileName: file.name,
                fileObj: file,
                providerName: 'Local Upload',
                type: 'file',
                size: formatFileSize(file.size)
            });
        });
        videosInput.value='';
        renderVideosTable();
    });

    renderVideosTable();
});
</script>
