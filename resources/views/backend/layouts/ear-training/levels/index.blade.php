@extends('backend.app')

@section('title', 'Ear Training Levels')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Ear Training Levels</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="javascript:void(0);">Ear Training</a></li>
                <li class="breadcrumb-item active" aria-current="page">Levels</li>
            </ol>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom" style="display: flex; justify-content: space-between;">
                    <h3 class="card-title">All Levels</h3>
                    <a href="{{ route('ear-training.levels.create') }}" class="btn btn-primary">Create New Level</a>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Level</th>
                                    <th>Short Description</th>
                                    <th>Premium</th>
                                    <th>Status</th>
                                    <th>Quizzes</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($levels as $index => $level)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ ucfirst($level->level) }}</td>
                                        <td>{{ $level->short_description ? Str::limit($level->short_description, 40) : '—' }}</td>
                                        <td>
                                            @if($level->is_premium)
                                                <span class="badge bg-danger"><i class="fa fa-lock"></i> Premium</span>
                                            @else
                                                <span class="badge bg-success"><i class="fa fa-unlock"></i> Tier 1</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $level->status == 'published' ? 'success' : 'warning' }}">
                                                {{ ucfirst($level->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('ear-training.quizzes.index', $level->id) }}"
                                                class="btn btn-sm btn-info">
                                                Manage Quizzes ({{ $level->quizzes->count() }})
                                            </a>
                                        </td>
                                        <td>
                                            <a href="{{ route('ear-training.levels.edit', $level->id) }}"
                                                class="btn btn-sm btn-primary">Edit</a>
                                            <button onclick="deleteLevel({{ $level->id }})"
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
        function deleteLevel(id) {
            if (confirm('Are you sure you want to delete this level? This will delete all associated quizzes and questions.')) {
                $.ajax({
                    url: "{{ route('ear-training.levels.destroy', ':id') }}".replace(':id', id),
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