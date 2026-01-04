@extends('backend.app')

@section('title', 'Import products Bokuns')

@section('content')
    {{-- PAGE-HEADER --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Import Products Bokuns</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="javascript:void(0);">Import Products Bokuns</a></li>
                <li class="breadcrumb-item active" aria-current="page">List</li>
            </ol>
        </div>
    </div>
    {{-- PAGE-HEADER --}}

    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom d-flex justify-content-end gap-2">
                    <button class="btn btn-success" id="bulkImport">Bulk Import</button>
                    <button class="btn btn-danger" id="bulkDelete">Bulk Delete</button>
                    <a href="#" class="btn btn-primary float-right" data-bs-toggle="modal"
                        data-bs-target="#searchModal">Search</a>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100" id="datatable">
                            <thead>
                                <tr>
                                    <th class="wd-15p border-bottom-0"><input type="checkbox" id="selectAll"></th>
                                    <th class="wd-15p border-bottom-0">#</th>
                                    <th class="wd-15p border-bottom-0">API ID</th>
                                    <th class="wd-15p border-bottom-0">Title</th>
                                    <th class="wd-15p border-bottom-0">Price</th>
                                    <th class="wd-15p border-bottom-0">City</th>
                                    <th class="wd-15p border-bottom-0">Thumbnail</th>
                                    <th class="wd-15p border-bottom-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {{-- dynamic data will be inserted here by DataTables --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Search Modal --}}
    <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title" id="searchModalLabel">Search Bokun Activities</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p>Search and import activities from Bokun API.</p>

                    <form id="searchForm">
                        @csrf

                        <div class="card">
                            <div class="card-header bg-light">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold">Required Filters</span>
                                    <small class="text-muted">These filters are required for the search</small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="pageNumber" class="form-label">Page <span
                                                class="text-danger">*</span></label>
                                        <input type="number" inputmode="decimal" required class="form-control"
                                            id="pageNumber" name="page" value="1" placeholder="Enter Page Number">
                                        <span class="text-danger error-text page_error"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pageSize" class="form-label">Page Size <span
                                                class="text-danger">*</span></label>
                                        <input type="number" required class="form-control" id="pageSize" name="size"
                                            value="10" placeholder="Enter Page Size">
                                        <span class="text-danger error-text size_error"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-light">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold">Text Search</span>
                                    <small class="text-muted">Configure text-based search options</small>
                                </div>
                            </div>
                            <div class="card-body">
                                <label for="textSearch" class="form-label">Activity Name</label>
                                <input type="text" class="form-control" id="textSearch" name="textSearch">
                                <span class="text-danger error-text textSearch_error"></span>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-light">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold">Date Range</span>
                                    <small class="text-muted">Filter activities by date range</small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="startDateFilter" class="form-label">Start Date</label>
                                        <input type="date" class="form-control" id="startDateFilter"
                                            name="startDateFilter">
                                        <span class="text-danger error-text startDateFilter_error"></span>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="endDateFilter" class="form-label">End Date</label>
                                        <input type="date" class="form-control" id="endDateFilter"
                                            name="endDateFilter">
                                        <span class="text-danger error-text endDateFilter_error"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="searchBtn">Search</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- View Modal --}}
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-0">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
                }
            });

            // Initialize DataTable
            let dTable = $('#datatable').DataTable({
                order: [],
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, "All"]
                ],
                processing: true,
                responsive: true,
                serverSide: true,
                language: {
                    processing: `<div class="text-center">
                        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>`
                },
                scroller: {
                    loadingIndicator: false
                },
                pagingType: "full_numbers",
                dom: "<'row justify-content-between table-topbar'<'col-md-2 col-sm-4 px-0'l><'col-md-2 col-sm-4 px-0'f>>tipr",
                ajax: {
                    url: "{{ route('tempProduct.index') }}",
                    type: "GET",
                },
                columns: [{
                        data: 'checkbox',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'product_api_id',
                        name: 'product_api_id',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'title',
                        name: 'title',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'price',
                        name: 'price',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'city',
                        name: 'city',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'thumbnail',
                        name: 'thumbnail',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],
            });

            // Select All Checkbox
            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', this.checked);
            });

            // Sync header checkbox with row checkboxes
            $(document).on('change', '.row-checkbox', function() {
                $('#selectAll').prop(
                    'checked',
                    $('.row-checkbox').length === $('.row-checkbox:checked').length
                );
            });

            // Get selected IDs
            function getSelectedIds() {
                let ids = [];
                $('.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                return ids;
            }

            // Bulk Import
            $('#bulkImport').on('click', function() {
                let ids = getSelectedIds();

                if (!ids.length) {
                    toastr.warning('No products selected.');
                    return;
                }

                // Show loading state
                $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Importing...');

                $.ajax({
                    url: "{{ route('tempProduct.bulkImport') }}",
                    type: "POST",
                    data: {
                        ids: ids
                    },
                    success: function(resp) {
                        toastr.success(resp.message || 'Selected products imported successfully.');
                        dTable.ajax.reload(null, false);
                        $('#selectAll').prop('checked', false);
                    },
                    error: function(xhr) {
                        let message = 'Failed to import the selected products. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        toastr.error(message);
                    },
                    complete: function() {
                        $('#bulkImport').prop('disabled', false).html('Bulk Import');
                    }
                });
            });

            // Bulk Delete
            $('#bulkDelete').on('click', function() {
                let ids = getSelectedIds();

                if (!ids.length) {
                    toastr.warning('Please select products to delete.');
                    return;
                }

                Swal.fire({
                    title: 'Delete selected products?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete all'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: "{{ route('tempProduct.bulkDelete') }}",
                        type: "DELETE",
                        data: {
                            ids: ids
                        },
                        success: function(resp) {
                            toastr.success(resp.message || 'Selected products deleted successfully.');
                            dTable.ajax.reload(null, false);
                            $('#selectAll').prop('checked', false);
                        },
                        error: function(xhr) {
                            let message = 'Bulk delete failed.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    });
                });
            });

            // Search Button in Modal
            $('#searchBtn').on('click', function() {
                // Reset all previous errors
                $('.error-text').text('');

                // Show loading state
                $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Searching...');

                $.ajax({
                    url: "{{ route('tempProduct.search') }}",
                    method: "POST",
                    data: $('#searchForm').serialize(),
                    success: function(resp) {
                        toastr.success(resp.message || 'Products searched and saved successfully.');
                        dTable.ajax.reload(null, false);
                        $('#searchModal').modal('hide');
                        $('#searchForm')[0].reset();
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON.errors;
                            Object.keys(errors).forEach(function(field) {
                                $('.' + field + '_error').text(errors[field][0]);
                            });
                            toastr.warning('Please fix the highlighted fields.');
                        } else {
                            let message = 'System error. Please contact support.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                message = xhr.responseJSON.message;
                            }
                            toastr.error(message);
                        }
                    },
                    complete: function() {
                        $('#searchBtn').prop('disabled', false).html('Search');
                    }
                });
            });

            // Utility function to format API enum values
            const formatEnum = (value) => {
                if (!value) return 'N/A';
                return value.toString().toLowerCase().split('_').map(word => word.charAt(0).toUpperCase() + word
                    .slice(1)).join(' ');
            };

            // Utility function to escape HTML
            const escapeHtml = (text) => {
                if (!text) return '';
                const map = {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                };
                return text.toString().replace(/[&<>"']/g, m => map[m]);
            };

            // Render Cancellation Policy
            const renderCancellationPolicy = (policy) => {
                if (!policy) {
                    return '<p class="text-muted">No Cancellation Policy Available</p>';
                }

                if (typeof policy === 'string') {
                    return `<p class="mb-0">${escapeHtml(policy)}</p>`;
                }

                if (Array.isArray(policy) && policy.length > 0) {
                    return policy.map(item => {
                        if (typeof item === 'string') {
                            return `<p class="mb-2">${escapeHtml(item)}</p>`;
                        }
                        return `
                            <div class="mb-3 border-start border-3 border-warning ps-3">
                                <h6 class="text-dark fw-bold mb-1">${escapeHtml(item.title || item.name || 'Policy Rule')}</h6>
                                <p class="small text-muted mb-0">${escapeHtml(item.description || item.text || item.details || 'Details unavailable')}</p>
                                ${item.percentage ? `<span class="badge bg-warning text-dark">Refund: ${escapeHtml(item.percentage)}%</span>` : ''}
                                ${item.hours ? `<span class="badge bg-info text-dark ms-1">Hours: ${escapeHtml(item.hours)}</span>` : ''}
                            </div>
                        `;
                    }).join('');
                }

                if (typeof policy === 'object' && policy !== null) {
                    let html = '<div class="cancellation-policy-details">';
                    const fields = [{
                            key: 'type',
                            label: 'Policy Type'
                        },
                        {
                            key: 'description',
                            label: 'Description'
                        },
                        {
                            key: 'refundable',
                            label: 'Refundable'
                        },
                        {
                            key: 'deadline',
                            label: 'Cancellation Deadline'
                        },
                        {
                            key: 'penalty',
                            label: 'Penalty'
                        },
                        {
                            key: 'refundPercentage',
                            label: 'Refund Percentage'
                        },
                        {
                            key: 'hoursBeforeStart',
                            label: 'Hours Before Start'
                        }
                    ];

                    let hasContent = false;
                    fields.forEach(({
                        key,
                        label
                    }) => {
                        if (policy[key] !== undefined && policy[key] !== null) {
                            hasContent = true;
                            let value = policy[key];
                            if (typeof value === 'boolean') {
                                value = value ? 'Yes' : 'No';
                            }
                            if (typeof value === 'string' && value.includes('_')) {
                                value = formatEnum(value);
                            }
                            html += `<p class="mb-2"><strong>${label}:</strong> ${escapeHtml(value)}</p>`;
                        }
                    });

                    if (!hasContent) {
                        Object.entries(policy).forEach(([key, value]) => {
                            if (value !== null && value !== undefined) {
                                const formattedKey = formatEnum(key);
                                let formattedValue;
                                if (typeof value === 'boolean') {
                                    formattedValue = value ? 'Yes' : 'No';
                                } else if (typeof value === 'object') {
                                    formattedValue = escapeHtml(JSON.stringify(value, null, 2));
                                } else {
                                    formattedValue = escapeHtml(value);
                                }
                                html += `<p class="mb-2"><strong>${formattedKey}:</strong> ${formattedValue}</p>`;
                            }
                        });
                    }

                    html += '</div>';
                    return html;
                }

                return '<p class="text-muted">No Cancellation Policy Data Available</p>';
            };

            // Product view button
            window.viewProduct = function(id, event) {
                event.preventDefault();

                let url = "{{ route('tempProduct.show', ':id') }}";
                url = url.replace(':id', id);

                // Show modal immediately with loading state
                $('#viewModal').modal('show');
                $('#viewModal .modal-body').html(`
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-3 text-muted">Loading product details...</p>
                    </div>
                `);

                $.ajax({
                    url: url,
                    type: 'GET',
                    success: function(response) {
                        const productData = response.fulldetails.data;

                        const cancellationPolicyHtml = renderCancellationPolicy(productData.cancellation_policy);

                        let html = `
<div class="card bg-white text-dark border-0 rounded-4 shadow-lg overflow-hidden">
    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom border-secondary sticky-top shadow-sm" style="background-color: #ffffff; z-index: 1056;">
        <h5 class="mb-0 fw-semibold">View Import Products Bokun</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>

    <div style="overflow-y: auto; max-height: calc(100vh - 160px);">
        <div class="p-4">
            <div class="mb-4">
                <h6 class="text-uppercase text-secondary mb-3">Product Details</h6>
                <div class="row g-4">
                    <div class="col-md-4">
                        <img id="mainImage"
                            src="${escapeHtml(productData.thumbnail || 'placeholder.jpg')}"
                            alt="${escapeHtml(productData.title || 'Product')}"
                            class="img-fluid rounded-3 mb-3 shadow-sm"
                            style="object-fit: cover; width:100%; height:220px;">
                        <div class="d-flex gap-2 flex-wrap">
                            ${(productData.media?.length ? productData.media : [productData.thumbnail])
                                .filter(img => img)
                                .map(img => `<img src="${escapeHtml(img)}" alt="Thumbnail" onclick="document.getElementById('mainImage').src='${escapeHtml(img)}'" class="rounded-2 border border-light" style="width:60px;height:60px;object-fit:cover;cursor:pointer;">`).join('')}
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h3 class="fw-bolder mb-2">${escapeHtml(productData.title || 'Untitled Product')}</h3>
                        <p class="text-muted small mb-3">
                            ${productData.description?.length > 300 ? escapeHtml(productData.description.substring(0, 300)) + '...' : escapeHtml(productData.description || 'No detailed summary available.')}
                        </p>
                        <div class="d-flex flex-wrap gap-2 mb-4 pt-2">
                            <span class="badge bg-primary rounded-pill">${escapeHtml(productData.product_category || 'Category N/A')}</span>
                            <span class="badge bg-secondary rounded-pill">Activity: ${formatEnum(productData.activityType)}</span>
                            <span class="badge bg-info text-dark rounded-pill">Booking: ${formatEnum(productData.bookingType)}</span>
                            <span class="badge ${productData.published ? 'bg-success' : 'bg-danger'} text-white rounded-pill">Published: ${productData.published ? 'Yes' : 'No'}</span>
                        </div>
                        <div class="row small border-top pt-3 border-light">
                            <div class="col-sm-6 col-md-4">
                                <p class="mb-1 text-uppercase text-muted">Duration:</p>
                                <p class="mb-3 fw-semibold">${escapeHtml(productData.features?.Duration || 'N/A')}</p>
                                <p class="mb-1 text-uppercase text-muted">Difficulty:</p>
                                <p class="mb-3 fw-semibold">${escapeHtml(productData.features?.Difficulty || 'N/A')}</p>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <p class="mb-1 text-uppercase text-muted">Pickup Service:</p>
                                <p class="mb-3 fw-semibold">${escapeHtml(productData.features?.['Pickup Service'] || 'N/A')}</p>
                                <p class="mb-1 text-uppercase text-muted">Private Tour:</p>
                                <p class="mb-3 fw-semibold">${escapeHtml(productData.features?.['Private Tour'] || 'No')}</p>
                            </div>
                            <div class="col-sm-12 col-md-4">
                                <p class="mb-1 text-uppercase text-muted">Capacity Type:</p>
                                <p class="mb-3 fw-semibold">${formatEnum(productData.capacityType)}</p>
                                <p class="mb-1 text-uppercase text-muted">Pass Capacity:</p>
                                <p class="mb-3 fw-semibold">${escapeHtml(productData.passCapacity || 'N/A')}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-4 border-top pt-4 border-light">
                <h6 class="text-uppercase text-secondary mb-3">Pricing & Vendor</h6>
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h3 class="text-success fw-bolder mb-1">$${escapeHtml(productData.tickets?.[0]?.price || 'N/A')}</h3>
                        <p class="small text-muted mb-0">Currency: ${escapeHtml(productData.vendor?.currency || 'USD')}</p>
                    </div>
                    <div class="col-md-6 text-md-start pt-3 pt-md-0">
                        <p class="fw-bold fs-5 mb-1">${escapeHtml(productData.vendor?.name || 'Vendor N/A')}</p>
                        <p class="small mb-1 text-info">⭐ ${escapeHtml(productData.vendor?.rating || 0)} (${escapeHtml(productData.vendor?.reviews || 0)} reviews)</p>
                        ${productData.vendor?.link ? `<a href="${escapeHtml(productData.vendor.link)}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-info btn-sm mt-2">Visit Vendor <i class="bi bi-box-arrow-up-right"></i></a>` : ''}
                    </div>
                </div>
            </div>

            <div class="mb-4 border-top pt-4 border-light">
                <h6 class="text-uppercase text-secondary mb-3">Reviews</h6>
                <div class="d-flex align-items-center">
                    <h4 class="mb-1 text-warning me-3">⭐ ${escapeHtml(productData.reviewRating || 0)}</h4>
                    <p class="small text-muted mb-0">${escapeHtml(productData.reviewCount || 0)} Bokun reviews</p>
                </div>
                ${(productData.vendor?.rating || 0) > 0 ? `<p class="small text-info mt-1 mb-0">⭐ ${escapeHtml(productData.vendor.rating)} (${escapeHtml(productData.vendor.reviews)} TripAdvisor reviews)</p>` : ''}
            </div>

            <div class="mb-4 border-top pt-4 border-light">
                <h6 class="text-uppercase text-secondary mb-3">Location Information</h6>
                <p class="mb-1"><strong>Country:</strong> ${escapeHtml(productData.location?.country || 'N/A')}</p>
                <p class="mb-1"><strong>City:</strong> ${escapeHtml(productData.location?.city || 'N/A')}</p>
                <p class="mb-1"><strong>Timezone:</strong> ${escapeHtml(productData.time_zone || 'N/A')}</p>
            </div>

            <div class="accordion accordion-flush" id="bokunDetails">
                ${[
                    ['Highlights', productData.highlights],
                    ['Inclusions', productData.inclusions],
                    ['Exclusions', productData.exclusions],
                    ['Itinerary', productData.itinerary],
                    ['Why This Tour', productData.why_things_to_do],
                    ['Cancellation Policy', cancellationPolicyHtml],
                    ['Know Before You Go', productData.know_before_you_go],
                ].map(([title, content], i) => {
                    let bodyContent;
                    if (title === 'Itinerary' && Array.isArray(content) && content.length > 0) {
                        bodyContent = content.map((item, index) => `
                            <div class="itinerary-step mb-3 ps-3">
                                <h6 class="text-dark fw-bold mb-0">${index + 1}. ${escapeHtml(item.title || 'Step')}</h6>
                                <p class="small text-muted mb-0">${escapeHtml(item.description || 'Details unavailable')}</p>
                            </div>
                        `).join('');
                    } else if (title === 'Cancellation Policy') {
                        bodyContent = content;
                    } else if (content) {
                        bodyContent = escapeHtml(content);
                    } else {
                        bodyContent = 'No data available';
                    }
                    return `
                        <div class="accordion-item bg-white border-light">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed bg-white text-dark fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#section${i}" aria-expanded="false" aria-controls="section${i}">
                                    ${escapeHtml(title)}
                                </button>
                            </h2>
                            <div id="section${i}" class="accordion-collapse collapse" data-bs-parent="#bokunDetails">
                                <div class="accordion-body small text-muted">${bodyContent}</div>
                            </div>
                        </div>
                    `;
                }).join('')}
            </div>

            <div class="border-top pt-4 mt-4 border-light">
                <h6 class="text-uppercase text-secondary mb-3">Technical Data</h6>
                <p class="mb-1 small"><strong>Cutoff Time:</strong> ${escapeHtml(productData.cutoffType || 'N/A')} (${escapeHtml(productData.cutoffReferenceHour || '00')}:${escapeHtml(productData.cutoffReferenceMinute || '00')})</p>
                <p class="mb-1 small"><strong>Passport Required:</strong> ${productData.passportRequired ? 'Yes' : 'No'}</p>
                <p class="mb-1 small"><strong>Booking Questions:</strong> ${escapeHtml(productData.bookingQuestions?.length || 0)}</p>
            </div>
        </div>
    </div>
</div>`;

                        $('#viewModal .modal-body').html(html);
                    },
                    error: function(err) {
                        toastr.error('Failed to fetch product details.');
                        console.error(err);
                        $('#viewModal').modal('hide');
                    }
                });
            };

            // Delete Confirm
            window.showDeleteConfirm = function(id) {
                event.preventDefault();
                Swal.fire({
                    title: 'Are you sure you want to delete this record?',
                    text: 'If you delete this, it will be gone forever.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!',
                }).then((result) => {
                    if (result.isConfirmed) {
                        deleteItem(id);
                    }
                });
            };

            // Delete Button
            function deleteItem(id) {
                let url = "{{ route('tempProduct.destroy', ':id') }}";
                let csrfToken = '{{ csrf_token() }}';
                
                $.ajax({
                    type: "DELETE",
                    url: url.replace(':id', id),
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    success: function(resp) {
                        dTable.ajax.reload(null, false);
                        if (resp.success || resp['t-success']) {
                            toastr.success(resp.message || 'Product deleted successfully.');
                        } else {
                            toastr.error(resp.message || 'Failed to delete product.');
                        }
                    },
                    error: function(error) {
                        toastr.error('An error occurred. Please try again.');
                    }
                });
            }
        });
    </script>
@endpush