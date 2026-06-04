@extends('backend.app')

@section('title', 'Firebase Settings')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Firebase Settings</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="javascript:void(0);">Settings</a></li>
                <li class="breadcrumb-item active" aria-current="page">Firebase</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12 col-xl-12 col-md-12 col-sm-12">
            <div class="card box-shadow-0">
                <div class="card-body">
                    <form method="post" action="{{ route('firebase.setting.update') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="alert alert-info">
                            <h4 class="alert-heading"><i class="fe fe-info me-2"></i>Push Notifications Configuration</h4>
                            <p>To enable Push Notifications for your mobile apps via Firebase Cloud Messaging (FCM), you must provide a valid Service Account JSON credential file. You can download this from your Firebase Project Console under <strong>Project Settings > Service accounts > Generate new private key</strong>.</p>
                        </div>

                        <div class="form-group mb-4">
                            <label for="firebase_credentials" class="form-label fw-bold">Firebase Credentials (JSON File):</label>
                            <input type="file" class="dropify @error('firebase_credentials') is-invalid @enderror" 
                                name="firebase_credentials" 
                                id="firebase_credentials" 
                                data-allowed-file-extensions="json"
                                data-default-file="{{ file_exists(storage_path('app/firebase-credentials.json')) ? 'Credentials currently uploaded and active.' : '' }}">
                            @error('firebase_credentials')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group mb-0">
                            <button class="btn btn-primary" type="submit"><i class="fe fe-upload me-2"></i>Upload and Apply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
