@extends('backend.app')

@section('title', 'Edit Ear Training Quiz')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Ear Training Quiz</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('ear-training.quizzes.index', $quiz->ear_training_level_id) }}">Quizzes</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('ear-training.quizzes.update', $quiz->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="title">Quiz Title</label>
                            <input type="text" name="title" id="title" class="form-control" value="{{ $quiz->title }}" required placeholder="e.g. Level 1 -- T and S only">
                        </div>
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea name="description" id="description" class="form-control" rows="3" placeholder="e.g. Two-function movements. Hear the contrast between home and departure.">{{ $quiz->description }}</textarea>
                        </div>
                        <div class="form-group">
                            <label for="order">Display Order</label>
                            <input type="number" name="order" id="order" class="form-control" value="{{ $quiz->order }}" required>
                        </div>
                        <div class="form-group">
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="is_premium" value="1" {{ $quiz->is_premium ? 'checked' : '' }}>
                                <span class="custom-control-label">Is Premium (Locked)</span>
                            </label>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="published" {{ $quiz->status == 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ $quiz->status == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Update Quiz</button>
                            <a href="{{ route('ear-training.quizzes.index', $quiz->ear_training_level_id) }}" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
