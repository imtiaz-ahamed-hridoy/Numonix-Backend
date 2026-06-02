@extends('backend.app')

@section('title', 'CMS Pages')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">CMS Pages</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <a href="{{ route('cms.pages.create') }}" class="btn btn-primary">Create Page</a>
        </div>
    </div>

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100" id="cms-pages-table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Slug</th>
                                    <th>Published</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pages as $p)
                                    <tr>
                                        <td>{{ $p->title }}</td>
                                        <td>{{ $p->slug }}</td>
                                        <td>
                                            <span class="badge bg-{{ $p->published ? 'success' : 'warning' }}">
                                                {{ $p->published ? 'Yes' : 'No' }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('cms.pages.edit', $p->id) }}" class="btn btn-sm btn-secondary" aria-label="Edit page {{ $p->title }}">Edit</a>
                                            <form action="{{ route('cms.pages.destroy', $p->id) }}" method="POST" class="d-inline-block ms-1" data-delete-form>
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" aria-label="Delete page {{ $p->title }}">Delete</button>
                                            </form>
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
        $(function(){
            // initialize datatable
            if($.fn.DataTable) {
                $('#cms-pages-table').DataTable({
                    responsive: true,
                    pageLength: 25,
                    columnDefs: [{ orderable: false, targets: 3 }]
                });
            }

            // sweetalert delete confirmation for forms with data-delete-form
            $(document).on('submit', 'form[data-delete-form]', function(e){
                e.preventDefault();
                const form = this;
                Swal.fire({
                    title: 'Delete page?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then((res)=>{
                    if(res.isConfirmed) form.submit();
                });
            });
        });
    </script>
@endpush
