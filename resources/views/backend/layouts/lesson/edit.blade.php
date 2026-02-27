@extends('backend.app')

@section('title', 'Lesson Edit')

@section('content')
    {{-- PAGE-HEADER --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Lesson Form</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="javascript:void(0);">Lesson</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>
    {{-- PAGE-HEADER END --}}

    <div class="row">
        <div class="col-lg-12 col-xl-12 col-md-12 col-sm-12">
            <div class="card box-shadow-0">
                <div class="card-body">

                    <form method="POST" action="{{ route('lesson.update', $lesson->id) }}" enctype="multipart/form-data"
                        novalidate>
                        @csrf
                        @method('POST')




                        {{-- title --}}
                        <div class="form-group mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" name="title" id="title"
                                class="form-control @error('title') is-invalid @enderror" placeholder="Lesson title"
                                value="{{ old('title', $lesson->title) }}" required>
                            @error('title')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- slug --}}
                        <div class="form-group mb-3">
                            <label for="slug" class="form-label">Slug</label>
                            <input type="text" name="slug" id="slug"
                                class="form-control @error('slug') is-invalid @enderror" placeholder="lesson-title-slug"
                                value="{{ old('slug', $lesson->slug) }}">
                            <small class="text-muted">Optional. Leave blank to keep existing slug.</small>
                            @error('slug')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>



                        {{-- summary (Summernote) --}}
                        <div class="mb-3">
                            <label for="summary" class="form-label">Summary</label>
                            <textarea name="summary" id="summary" rows="6"
                                class="form-control summernote @error('summary') is-invalid @enderror">{{ old('summary', $lesson->summary) }}</textarea>
                            @error('summary')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- thumbnail image --}}
                        <div class="mb-3">
                            <label for="thumbnail" class="form-label">Lesson Thumbnail</label>
                            <input type="file" name="thumbnail" id="thumbnail"
                                class="form-control @error('thumbnail') is-invalid @enderror" accept="image/*">
                            @if($lesson->thumnail_image_url)
                                <div class="mt-2">
                                    <img src="{{ $lesson->thumnail_image_url }}" alt="Thumbnail" style="max-height: 100px;">
                                </div>
                            @endif
                            @error('thumbnail')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- status --}}
                        <div class="form-group mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-control @error('status') is-invalid @enderror"
                                required>
                                <option value="active" {{ old('status', $lesson->status) == 'active' ? 'selected' : '' }}>
                                    Active
                                </option>
                                <option value="coming_soon"
                                    {{ old('status', $lesson->status) == 'coming_soon' ? 'selected' : '' }}>
                                    Coming Soon
                                </option>
                                <option value="inactive"
                                    {{ old('status', $lesson->status) == 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>
                            </select>
                            @error('status')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- is_published --}}
                        <div class="form-group mb-3">
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="is_published" value="1"
                                    {{ old('is_published', $lesson->is_published) ? 'checked' : '' }}>
                                <span class="custom-control-label">Published</span>
                            </label>
                            @error('is_published')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- sort_order --}}
                        <div class="form-group mb-4">
                            <label for="sort_order" class="form-label">Sort Order</label>
                            <input type="number" name="sort_order" id="sort_order"
                                class="form-control @error('sort_order') is-invalid @enderror" placeholder="e.g. 1"
                                value="{{ old('sort_order', $lesson->sort_order) }}">
                            @error('sort_order')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- Lesson Content Points --}}
                        <div class="card bg-light mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="card-title mb-0">Lesson Description Points</h4>
                                <button type="button" class="btn btn-success btn-sm" id="add-point">
                                    <i class="fe fe-plus"></i> Add Point
                                </button>
                            </div>
                            <div class="card-body">
                                <div id="points-container">
                                    @foreach ($lesson->contents as $index => $point)
                                        <div class="point-row mb-4 p-3 border bg-white shadow-sm" data-index="{{ $index }}">
                                            <input type="hidden" name="contents[{{ $index }}][id]" value="{{ $point->id }}">
                                            <div class="d-flex justify-content-between mb-2">
                                                <h5>Point #{{ $index + 1 }}</h5>
                                                <button type="button" class="btn btn-danger btn-sm remove-point">
                                                    <i class="fe fe-x"></i>
                                                </button>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group mb-2">
                                                        <label class="form-label">Point Description</label>
                                                        <textarea name="contents[{{ $index }}][text]" class="form-control" rows="3">{{ $point->content }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group mb-2">
                                                        <label class="form-label">Point Image</label>
                                                        <input type="file" name="contents[{{ $index }}][image]" class="form-control" accept="image/*">
                                                        @if($point->image_url)
                                                            <div class="mt-1">
                                                                <img src="{{ $point->image_url }}" alt="Point Image" style="max-height: 50px;">
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group mb-2">
                                                        <label class="form-label">Point Audio</label>
                                                        <input type="file" name="contents[{{ $index }}][audio]" class="form-control" accept="audio/*">
                                                        @if($point->audio_url)
                                                            <div class="mt-1">
                                                                <small class="text-success">Audio uploaded</small>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="form-group">
                            <button class="btn btn-primary" type="submit">Update</button>
                            <a href="{{ route('lesson.index') }}" class="btn btn-danger me-2">Cancel</a>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.summernote').summernote({
                height: 250
            });

            let pointIndex = {{ $lesson->contents->count() }};

            function createPointRow(index) {
                return `
                    <div class="point-row mb-4 p-3 border bg-white shadow-sm" data-index="${index}">
                        <div class="d-flex justify-content-between mb-2">
                            <h5>Point #${index + 1}</h5>
                            <button type="button" class="btn btn-danger btn-sm remove-point">
                                <i class="fe fe-x"></i>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-2">
                                    <label class="form-label">Point Description</label>
                                    <textarea name="contents[${index}][text]" class="form-control" rows="3" placeholder="Enter point content..."></textarea>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-2">
                                    <label class="form-label">Point Image</label>
                                    <input type="file" name="contents[${index}][image]" class="form-control" accept="image/*">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group mb-2">
                                    <label class="form-label">Point Audio</label>
                                    <input type="file" name="contents[${index}][audio]" class="form-control" accept="audio/*">
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }

            $('#add-point').on('click', function() {
                $('#points-container').append(createPointRow(pointIndex++));
            });

            $(document).on('click', '.remove-point', function() {
                $(this).closest('.point-row').remove();
                $('.point-row').each(function(i) {
                    $(this).find('h5').text('Point #' + (i + 1));
                });
            });

            $('form').on('submit', function(e) {
                $('.summernote').each(function() {
                    let html = $(this).summernote('code');
                    let text = $('<div>').html(html).text().replace(/\u00A0/g, ' ').trim();

                    if ($(this).attr('name') === 'summary' && !text.length) {
                        e.preventDefault();
                        toastr.error('Summary is required.');
                        return false;
                    }

                    $(this).val(html);
                });
            });
        });
    </script>
@endpush
