{{-- =========================
     PRODUCT VIDEOS UPLOAD - Create Page
========================== --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-column align-items-start">
        <h4 class="mb-1 text-primary fw-semibold">Product Videos</h4>
        <small class="text-muted">Upload multiple video files (mp4, mov, avi, mkv). Max 50MB per video.</small>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Select Video Files</label>
            <input type="file" class="form-control" id="videos_input" accept="video/*" multiple>
        </div>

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

        <input type="hidden" name="videos_data" id="videos_data_json" value='[]'>
    </div>
</div>

<style>
.video-preview { width:60px; height:60px; object-fit:cover; border-radius:4px; border:1px solid #dee2e6; display:flex; align-items:center; justify-content:center; background:#f8f9fa; }
.table tbody tr:hover { background-color:#f8f9fa; }
.btn-sm { padding:0.25rem 0.5rem; font-size:0.875rem; }
</style>

<script>
(function(){
    const videosInput = document.getElementById('videos_input'),
          videosTable = document.getElementById('videos_table'),
          videosDataJson = document.getElementById('videos_data_json');

    let uploadedVideos = [];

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
            return;
        }
        videosTable.innerHTML='';
        uploadedVideos.forEach((video,index)=>{
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><div class="video-preview"><i class="fas fa-video text-muted"></i></div></td>
                <td>${video.fileName}</td>
                <td>${video.size}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-video" data-index="${index}">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                </td>
            `;
            videosTable.appendChild(tr);
        });

        document.querySelectorAll('.remove-video').forEach(btn=>{
            btn.addEventListener('click',()=>{ uploadedVideos.splice(parseInt(btn.dataset.index),1); renderVideosTable(); });
        });

        videosDataJson.value = JSON.stringify(uploadedVideos);
    };

    videosInput.addEventListener('change', e=>{
        Array.from(e.target.files).forEach(file=>{
            if(!file.type.startsWith('video/')) return;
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
})();
</script>
