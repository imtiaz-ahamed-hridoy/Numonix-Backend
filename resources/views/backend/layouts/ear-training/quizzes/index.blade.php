@extends('backend.app')

@section('title', 'Level Quizzes')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Quizzes for: {{ ucfirst($level->level) }}</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('ear-training.levels.index') }}">Levels</a></li>
                <li class="breadcrumb-item active" aria-current="page">Quizzes</li>
            </ol>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom" style="display: flex; justify-content: space-between;">
                    <h3 class="card-title">Quizzes</h3>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuizModal">Add New Quiz</button>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100">
                            <thead>
                                <tr>
                                    <th># / Order</th>
                                    <th>Title</th>
                                    <th>Premium</th>
                                    <th>Status</th>
                                    <th>Questions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($level->quizzes as $index => $quiz)
                                    <tr>
                                        <td>{{ $quiz->order }}</td>
                                        <td>
                                            <strong>{{ $quiz->title ?? 'Quiz ' . ($index + 1) }}</strong>
                                            @if($quiz->description)
                                                <p class="text-muted mb-0"><small>{{ Str::limit($quiz->description, 50) }}</small></p>
                                            @endif
                                        </td>
                                        <td>
                                            @if($quiz->is_premium)
                                                <span class="badge bg-danger"><i class="fa fa-lock"></i> Premium</span>
                                            @else
                                                <span class="badge bg-success"><i class="fa fa-unlock"></i> Tier 1</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $quiz->status == 'published' ? 'success' : 'warning' }}">
                                                {{ ucfirst($quiz->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('ear-training.questions.index', $quiz->id) }}"
                                                class="btn btn-sm btn-info">
                                                Manage Questions ({{ $quiz->questions->count() }})
                                            </a>
                                        </td>
                                        <td>
                                            <a href="{{ route('ear-training.quizzes.edit', $quiz->id) }}" class="btn btn-sm btn-primary">Edit</a>
                                            <button onclick="deleteQuiz({{ $quiz->id }})"
                                                class="btn btn-sm btn-danger">Delete</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Quiz Modal -->
    <div class="modal fade" id="addQuizModal" tabindex="-1" aria-labelledby="addQuizModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('ear-training.quizzes.store', $level->id) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addQuizModalLabel">Add New Quiz</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mb-3">
                            <label for="title">Quiz Title</label>
                            <input type="text" name="title" id="title" class="form-control" required placeholder="e.g. Level 1 -- T and S only">
                        </div>
                        <div class="form-group mb-3">
                            <label for="description">Description (Optional)</label>
                            <textarea name="description" id="description" class="form-control" rows="3" placeholder="e.g. Two-function movements..."></textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label for="order">Display Order</label>
                            <input type="number" name="order" id="order" class="form-control" value="0" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="is_premium" value="1">
                                <span class="custom-control-label">Is Premium (Locked)</span>
                            </label>
                        </div>
                        <div class="form-group mb-3">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="form-control">
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function deleteQuiz(id) {
            if (confirm('Are you sure you want to delete this quiz?')) {
                $.ajax({
                    url: "{{ route('ear-training.quizzes.destroy', ':id') }}".replace(':id', id),
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function (response) {
                        if (response['t-success']) {
                            toastr.success(response.message);
                            location.reload();
                        }
                    }
                });
            }
        }
    </script>
@endpush