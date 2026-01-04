@extends('backend.app')

@section('title', 'Edit Product')

@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Product</h1></div>
    <div class="ms-auto pageheader-btn">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="javascript:void(0);">Edit</a></li>
            <li class="breadcrumb-item active" aria-current="page">Product</li>
        </ol>
    </div>
</div>

<form method="post" action="{{ route('product.update', $product->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    {{-- Category Section --}}
    @include('backend.layouts.product.updateForm.categoryForm')

    {{-- Barcode Section --}}
    @include('backend.layouts.product.updateForm.barcodeForm')

    {{-- Vendor Section --}}
    @include('backend.layouts.product.updateForm.vendorForm') 

    {{-- Product Details --}}
    @include('backend.layouts.product.updateForm.productForm')

    {{-- Location --}}
    @include('backend.layouts.product.updateForm.locationForm')

    {{-- Cancellation Policy --}}
    @include('backend.layouts.product.updateForm.cancellationPolicyForm')

    {{-- Pricing --}}
    @include('backend.layouts.product.updateForm.pricingForm')

    {{-- Booking Questions --}}
    @include('backend.layouts.product.updateForm.bookingQuestionForm') 

    {{-- Passenger Fields --}}
    @include('backend.layouts.product.updateForm.passengerFields') 

    {{-- Hotel Contact Fields --}}
    @include('backend.layouts.product.updateForm.hotelContactFields') 

    {{-- Keywords --}}
    @include('backend.layouts.product.updateForm.keywordsForm')

    {{-- Hotel Keywords --}}
    @include('backend.layouts.product.updateForm.hotelKeywords') 

    {{-- Images--}}
    {{-- @include('backend.layouts.product.updateForm.image') --}}

    {{-- Videos --}}
    {{-- @include('backend.layouts.product.updateForm.video')  --}}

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
