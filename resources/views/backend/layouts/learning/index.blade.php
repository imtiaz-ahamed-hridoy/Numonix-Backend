@extends('backend.app')
@section('title', 'Learning Module List')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title">Learning Modules</h4>
                <a href="{{ route('learning.create') }}" class="btn btn-primary">Add New Module</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="learningTable" class="table table-bordered table-striped w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Category</th>
                                <th>Title</th>
                                <th>Sort Order</th>
                                <th>Status</th>
                                <th>Published</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#learningTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('learning.index') }}",
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'category', name: 'category' },
                { data: 'title', name: 'title' },
                { data: 'sort_order', name: 'sort_order' },
                { data: 'status', name: 'status' },
                { data: 'is_published', name: 'is_published' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
    });

    function showDeleteConfirm(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: "DELETE",
                    url: "{{ route('learning.destroy', '') }}/" + id,
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response['t-success']) {
                            $('#learningTable').DataTable().ajax.reload();
                            toastr.success(response.message);
                        }
                    }
                });
            }
        })
    }
</script>
@endpush
