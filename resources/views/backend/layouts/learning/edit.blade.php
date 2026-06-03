@extends('backend.app')
@section('title', 'Edit Learning Module')

@section('content')
<div class="row">
    <div class="col-12">
        <form action="{{ route('learning.update', $learning->id) }}" method="POST" enctype="multipart/form-data" id="learningForm">
            @csrf
            
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title">Edit Learning Module</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label>Category *</label>
                            <select name="category" class="form-control" required>
                                <option value="lesson" {{ $learning->category == 'lesson' ? 'selected' : '' }}>Lesson</option>
                                <option value="core_theory" {{ $learning->category == 'core_theory' ? 'selected' : '' }}>Core Theory</option>
                                <option value="advanced_insight" {{ $learning->category == 'advanced_insight' ? 'selected' : '' }}>Advanced Insights</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Title *</label>
                            <input type="text" name="title" class="form-control" value="{{ $learning->title }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Subtitle</label>
                            <input type="text" name="subtitle" class="form-control" value="{{ $learning->subtitle }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Read Time (e.g. 15 min)</label>
                            <input type="text" name="read_time" class="form-control" value="{{ $learning->read_time }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ $learning->sort_order }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Status *</label>
                            <select name="status" class="form-control" required>
                                <option value="active" {{ $learning->status == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="coming_soon" {{ $learning->status == 'coming_soon' ? 'selected' : '' }}>Coming Soon</option>
                                <option value="inactive" {{ $learning->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Published *</label>
                            <select name="is_published" class="form-control" required>
                                <option value="1" {{ $learning->is_published ? 'selected' : '' }}>Yes</option>
                                <option value="0" {{ !$learning->is_published ? 'selected' : '' }}>No</option>
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label>Thumbnail Image (Leave blank to keep current)</label>
                            <input type="file" name="thumbnail" class="form-control">
                            @if($learning->thumnail_image_url)
                                <img src="{{ $learning->thumnail_image_url }}" alt="Thumbnail" class="mt-2" style="max-height: 50px;">
                            @endif
                        </div>
                        <div class="col-md-12 mb-3">
                            <label>Summary</label>
                            <textarea name="summary" class="form-control" rows="3">{{ $learning->summary }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">Pages & Elements Builder</h4>
                    <button type="button" class="btn btn-sm btn-primary" id="addPageBtn">Add New Page</button>
                </div>
                <div class="card-body" id="pagesContainer">
                    <!-- Existing Pages -->
                    @foreach($learning->pages as $pIndex => $page)
                        <div class="border p-3 mb-4 rounded bg-light page-block" data-page-index="{{ $pIndex }}">
                            <div class="d-flex justify-content-between mb-3">
                                <h5>Page {{ $pIndex + 1 }}</h5>
                                <button type="button" class="btn btn-sm btn-danger remove-page">Remove Page</button>
                            </div>
                            <input type="hidden" name="pages[{{ $pIndex }}][page_number]" value="{{ $page->page_number }}">
                            <div class="mb-3">
                                <label>Page Title (Optional)</label>
                                <input type="text" name="pages[{{ $pIndex }}][title]" class="form-control" value="{{ $page->title }}">
                            </div>
                            
                            <h6 class="mt-4">Elements</h6>
                            <div class="elements-container mb-3" id="elements-container-{{ $pIndex }}">
                                @foreach($page->elements as $eIndex => $element)
                                    <div class="border p-2 mb-2 bg-white element-block">
                                        <div class="d-flex justify-content-between mb-2">
                                            <strong>Type: <span class="text-uppercase text-primary">{{ str_replace('_', ' ', $element->type) }}</span></strong>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-element"><i class="fe fe-x"></i> Remove</button>
                                        </div>
                                        <input type="hidden" name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][type]" value="{{ $element->type }}">
                                        
                                        @if(in_array($element->type, ['title', 'subtitle', 'text', 'highlight_text']))
                                            <textarea name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][data]" class="form-control">{{ is_string($element->data) ? $element->data : json_encode($element->data) }}</textarea>
                                        @elseif(in_array($element->type, ['image', 'transparent_image', 'audio']))
                                            @if($element->file_url)
                                                <div class="mb-2">
                                                    <a href="{{ $element->file_url }}" target="_blank">View Current File</a>
                                                    <input type="hidden" name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][existing_file_url]" value="{{ $element->file_url }}">
                                                </div>
                                            @endif
                                            <input type="file" name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][file]" class="form-control mb-2">
                                            <input type="text" name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][data]" class="form-control" value="{{ is_string($element->data) ? $element->data : json_encode($element->data) }}" placeholder="Label/Caption (JSON string optional)">
                                        @elseif($element->type === 'info_box')
                                            <input type="text" class="form-control mb-2" value="{{ is_string($element->data) ? $element->data : json_encode($element->data) }}" name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][data]">
                                        @elseif(in_array($element->type, ['bullet_list', 'table']))
                                            <textarea name="pages[{{ $pIndex }}][elements][{{ $eIndex }}][data]" class="form-control" rows="3">{{ is_string($element->data) ? $element->data : json_encode($element->data) }}</textarea>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            
                            <div class="d-flex gap-2">
                                <select class="form-control w-auto element-type-selector" id="element-type-{{ $pIndex }}">
                                    <option value="title">Title</option>
                                    <option value="subtitle">Subtitle</option>
                                    <option value="text">Paragraph Text</option>
                                    <option value="highlight_text">Highlight Text</option>
                                    <option value="bullet_list">Bullet List</option>
                                    <option value="table">Data Table</option>
                                    <option value="audio">Audio Player</option>
                                    <option value="image">Image</option>
                                    <option value="transparent_image">Transparent Image</option>
                                    <option value="info_box">Info Box</option>
                                </select>
                                <button type="button" class="btn btn-sm btn-secondary add-element-btn" data-page-id="{{ $pIndex }}">Add Element</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="text-end mb-5">
                <button type="submit" class="btn btn-success btn-lg">Update Entire Module</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let pageIndex = {{ $learning->pages->count() }};
    
    $('#addPageBtn').on('click', function() {
        let pId = pageIndex++;
        let pageHtml = `
            <div class="border p-3 mb-4 rounded bg-light page-block" data-page-index="${pId}">
                <div class="d-flex justify-content-between mb-3">
                    <h5>Page ${pId + 1}</h5>
                    <button type="button" class="btn btn-sm btn-danger remove-page">Remove Page</button>
                </div>
                <input type="hidden" name="pages[${pId}][page_number]" value="${pId + 1}">
                <div class="mb-3">
                    <label>Page Title (Optional)</label>
                    <input type="text" name="pages[${pId}][title]" class="form-control">
                </div>
                
                <h6 class="mt-4">Elements</h6>
                <div class="elements-container mb-3" id="elements-container-${pId}"></div>
                
                <div class="d-flex gap-2">
                    <select class="form-control w-auto element-type-selector" id="element-type-${pId}">
                        <option value="title">Title</option>
                        <option value="subtitle">Subtitle</option>
                        <option value="text">Paragraph Text</option>
                        <option value="highlight_text">Highlight Text</option>
                        <option value="bullet_list">Bullet List</option>
                        <option value="table">Data Table</option>
                        <option value="audio">Audio Player</option>
                        <option value="image">Image</option>
                        <option value="transparent_image">Transparent Image</option>
                        <option value="info_box">Info Box</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-secondary add-element-btn" data-page-id="${pId}">Add Element</button>
                </div>
            </div>
        `;
        $('#pagesContainer').append(pageHtml);
    });

    $(document).on('click', '.remove-page', function() {
        $(this).closest('.page-block').remove();
    });

    $(document).on('click', '.add-element-btn', function() {
        let pId = $(this).data('page-id');
        let type = $(`#element-type-${pId}`).val();
        let eId = Date.now(); // unique ID for element
        
        let fieldsHtml = '';
        if (['title', 'subtitle', 'text', 'highlight_text'].includes(type)) {
            fieldsHtml = `<textarea name="pages[${pId}][elements][${eId}][data]" class="form-control" placeholder="Enter text content here..."></textarea>`;
        } else if (['image', 'transparent_image', 'audio'].includes(type)) {
            fieldsHtml = `
                <input type="file" name="pages[${pId}][elements][${eId}][file]" class="form-control mb-2" required>
                <input type="text" name="pages[${pId}][elements][${eId}][data]" class="form-control" placeholder="Label/Caption (JSON string optional)">
            `;
        } else if (type === 'info_box') {
            fieldsHtml = `
                <input type="text" class="form-control mb-2" placeholder="JSON structure required e.g. {'title':'Note', 'text':'...'}" name="pages[${pId}][elements][${eId}][data]">
            `;
        } else if (type === 'bullet_list' || type === 'table') {
            fieldsHtml = `
                <textarea name="pages[${pId}][elements][${eId}][data]" class="form-control" rows="3" placeholder="Enter valid JSON string for data array"></textarea>
                <small class="text-muted">For table: {"headers":["1","2"], "rows":[["A","B"]]} | For bullets: ["Item 1", "Item 2"]</small>
            `;
        }
        
        let elementHtml = `
            <div class="border p-2 mb-2 bg-white element-block">
                <div class="d-flex justify-content-between mb-2">
                    <strong>Type: <span class="text-uppercase text-primary">${type.replace('_', ' ')}</span></strong>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-element"><i class="fe removal"></i> Remove</button>
                </div>
                <input type="hidden" name="pages[${pId}][elements][${eId}][type]" value="${type}">
                ${fieldsHtml}
            </div>
        `;
        $(`#elements-container-${pId}`).append(elementHtml);
    });

    $(document).on('click', '.remove-element', function() {
        $(this).closest('.element-block').remove();
    });
</script>
@endpush
