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
                    <form action="{{ route('ear-training.quizzes.store', $level->id) }}" method="POST" class="d-flex gx-2">
                        @csrf
                        <select name="status" class="form-control me-2" style="width: 150px;">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Add New Quiz</button>
                    </form>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Status</th>
                                    <th>Questions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($level->quizzes as $index => $quiz)
                                    <tr>
                                        <td>Quiz {{ $index + 1 }}</td>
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