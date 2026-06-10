@extends('backend.app')

@section('title', 'Edit Ear Training Level')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Ear Training Level</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('ear-training.levels.index') }}">Levels</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('ear-training.levels.update', $level->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="level">Level</label>
                            <select name="level" id="level" class="form-control" required>
                                <option value="beginner" {{ $level->level == 'beginner' ? 'selected' : '' }}>Beginner</option>
                                <option value="intermediate" {{ $level->level == 'intermediate' ? 'selected' : '' }}>
                                    Intermediate</option>
                                <option value="advance" {{ $level->level == 'advance' ? 'selected' : '' }}>Advance</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="short_description">Short Description (Optional)</label>
                            <input type="text" name="short_description" id="short_description" class="form-control"
                                placeholder="Enter a short description for the level" maxlength="255"
                                value="{{ $level->short_description }}">
                        </div>
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea name="description" id="description" class="form-control"
                                rows="3">{{ $level->description }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="is_premium" value="1" {{ $level->is_premium ? 'checked' : '' }}>
                                <span class="custom-control-label">Is Premium (Locked for non-subscribers)</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="published" {{ $level->status == 'published' ? 'selected' : '' }}>Published
                                </option>
                                <option value="draft" {{ $level->status == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Update Level</button>
                            <a href="{{ route('ear-training.levels.index') }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection