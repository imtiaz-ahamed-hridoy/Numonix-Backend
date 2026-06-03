@extends('backend.app')

@section('title', 'Create CMS Page')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Create Page</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('cms.pages.index') }}">CMS Pages</a></li>
                <li class="breadcrumb-item active" aria-current="page">Create</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card box-shadow-0">
                <div class="card-body">
                    <form method="POST" action="{{ route('cms.pages.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Title</label>
                            <input name="title" value="{{ old('title') }}" class="form-control" placeholder="Page title (e.g. About Us)" required />
                            @error('title') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input name="slug" value="{{ old('slug') }}" class="form-control" placeholder="URL slug (lowercase, dash-separated)" required />
                            <small class="form-text text-muted">Example: about-us</small>
                            @error('slug') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input name="subtitle" value="{{ old('subtitle') }}" class="form-control" placeholder="Short subtitle (optional)" />
                            @error('subtitle') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group form-check">
                            <input type="checkbox" name="published" class="form-check-input" {{ old('published') ? 'checked' : '' }} /> <label class="form-check-label">Published</label>
                        </div>
                        <div class="form-group">
                            <button class="btn btn-primary">Create</button>
                            <a href="{{ route('cms.pages.index') }}" class="btn btn-danger ms-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
