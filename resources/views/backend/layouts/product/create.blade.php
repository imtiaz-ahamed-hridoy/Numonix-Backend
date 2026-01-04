@extends('backend.app')

@section('title', 'Create Product')

@push('styles')

<!-- Dropify CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/dropify/dist/css/dropify.min.css">
    
@endpush

@section('content')
<div class="page-header">
    <div><h1 class="page-title">Create Product</h1></div>
    <div class="ms-auto pageheader-btn">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="javascript:void(0);">Create</a></li>
            <li class="breadcrumb-item active" aria-current="page">Product</li>
        </ol>
    </div>
</div>

<form method="post" action="{{ route('product.store') }}" enctype="multipart/form-data">
    @csrf

    {{-- Category Section --}}
    @include('backend.layouts.product.form.categoryForm')

    {{-- Barcode Section --}}
    @include('backend.layouts.product.form.barcodeForm')

    {{-- Vendor Section --}}
    @include('backend.layouts.product.form.vendorForm') 

    {{-- Product Details --}}
    @include('backend.layouts.product.form.productForm')

    {{-- Location --}}
    @include('backend.layouts.product.form.locationForm')

    {{-- Cancellation Policy --}}
    @include('backend.layouts.product.form.cancellationPolicyForm')

    {{-- Pricing --}}
    @include('backend.layouts.product.form.pricingForm')

    {{-- Booking Questions --}}
    @include('backend.layouts.product.form.bookingQuestionForm') 

    {{-- Passenger Fields --}}
    @include('backend.layouts.product.form.passengerFields') 

    {{-- Hotel Contact Fields --}}
    @include('backend.layouts.product.form.hotelContactFields') 

    {{-- Keywords --}}
    @include('backend.layouts.product.form.keywordsForm')

    {{-- Hotel Keywords --}}
    @include('backend.layouts.product.form.hotelKeywords')  

    {{-- Images --}}
    {{-- @include('backend.layouts.product.form.image') --}}

    {{-- Videos --}}
    {{-- @include('backend.layouts.product.form.video') --}}

    <div class="form-group mt-3 mb-5">
        <button type="submit" class="btn btn-primary btn-lg px-5">
            <i class="fa fa-save me-2"></i>Submit
        </button>
        <a href="{{ route('product.index') }}" class="btn btn-secondary btn-lg px-5 ms-2">
            <i class="fa fa-times me-2"></i>Cancel
        </a>
    </div>
</form>
@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/dropify/dist/js/dropify.min.js"></script>

<script>

    $(document).ready(function() {
        // Initialize Dropify
        $('#demo').dropify();
    });

</script>
    
@endpush