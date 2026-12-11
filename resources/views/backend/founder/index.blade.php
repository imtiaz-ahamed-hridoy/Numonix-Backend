@extends('backend.app')

@section('title', 'Founder Programme Dashboard')

@section('content')
    {{-- PAGE-HEADER --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Founder Programme</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <a href="{{ route('founders.export') }}" class="btn btn-primary btn-icon text-white me-2">
                <span><i class="fe fe-download"></i></span> Export Founders CSV
            </a>
            <a href="{{ route('founders.feedback.export') }}" class="btn btn-outline-primary btn-icon me-2">
                <span><i class="fe fe-file-text"></i></span> Export Feedback CSV
            </a>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Founders</li>
            </ol>
        </div>
    </div>
    {{-- PAGE-HEADER --}}

    @if(session('t-success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('t-success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('t-error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('t-error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Visual CSV Import & Single Founder Invitation (No SSH/CLI Required) --}}
    <div class="row row-sm mb-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header border-bottom">
                    <h3 class="card-title mb-0">Import Approved Founders (Tally CSV)</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted fs-13 mb-3">
                        Upload your exported Tally CSV (requires an <code>email</code> column; optional <code>name</code> column). New or existing app users receive their activation email automatically, and existing Founders are safely skipped.
                    </p>
                    <form action="{{ route('founders.import') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <input type="file" name="csv_file" accept=".csv,.txt" class="form-control" style="max-width: 340px;" required>
                        <button type="submit" class="btn btn-primary">
                            <i class="fe fe-upload me-1"></i> Upload &amp; Send Invitations
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header border-bottom">
                    <h3 class="card-title mb-0">Quick Invite Single Founder</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted fs-13 mb-3">
                        Invite an individual applicant directly without preparing a CSV. Their 30-day Tier 2 (Founder) clock starts when they click their emailed activation link.
                    </p>
                    <form action="{{ route('founders.invite') }}" method="POST" class="row g-2 align-items-center">
                        @csrf
                        <div class="col-sm-5">
                            <input type="email" name="email" class="form-control" placeholder="founder@example.com" required>
                        </div>
                        <div class="col-sm-4">
                            <input type="text" name="name" class="form-control" placeholder="Full name (optional)">
                        </div>
                        <div class="col-sm-3 d-grid">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="fe fe-send me-1"></i> Send Invite
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="row">
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-primary">{{ $stats['totalFounders'] }}</h3>
                            <p class="text-muted fs-13 mb-0">Total Founders</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-success">{{ $stats['activeTrials'] }}</h3>
                            <p class="text-muted fs-13 mb-0">Active Trials</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-warning">{{ $stats['expiredTrials'] }}</h3>
                            <p class="text-muted fs-13 mb-0">Expired Trials</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-info">{{ $stats['converted'] }}</h3>
                            <p class="text-muted fs-13 mb-0">Converted (&pound;25/mo)</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-secondary">{{ $stats['conversionRate'] }}%</h3>
                            <p class="text-muted fs-13 mb-0">Conversion Rate</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-sm-12 col-md-6 col-xl-2">
            <div class="card overflow-hidden">
                <div class="card-body">
                    <div class="row">
                        <div class="col">
                            <h3 class="mb-2 fw-semibold text-dark">{{ $stats['reviewCompletionRate'] }}%</h3>
                            <p class="text-muted fs-13 mb-0">Review Rate</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Tabs and Table --}}
    <div class="row row-sm">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom">
                    <ul class="nav nav-tabs card-header-tabs">
                        <li class="nav-item">
                            <a class="nav-link {{ !request('status') ? 'active' : '' }}" href="{{ route('founders.index') }}">All Founders</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('status') === 'active' ? 'active' : '' }}" href="{{ route('founders.index', ['status' => 'active']) }}">Active Trials</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('status') === 'expired' ? 'active' : '' }}" href="{{ route('founders.index', ['status' => 'expired']) }}">Expired</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request('status') === 'converted' ? 'active' : '' }}" href="{{ route('founders.index', ['status' => 'converted']) }}">Converted</a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom w-100">
                            <thead>
                                <tr>
                                    <th class="border-bottom-0">#</th>
                                    <th class="border-bottom-0">Name</th>
                                    <th class="border-bottom-0">Email</th>
                                    <th class="border-bottom-0">Trial Ends</th>
                                    <th class="border-bottom-0">Review</th>
                                    <th class="border-bottom-0">Converted</th>
                                    <th class="border-bottom-0">Day 25 Sent</th>
                                    <th class="border-bottom-0">Day 30 Sent</th>
                                    <th class="border-bottom-0">Tier</th>
                                    <th class="border-bottom-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($founders as $founder)
                                <tr>
                                    <td>{{ $founder->id }}</td>
                                    <td>{{ $founder->name }}</td>
                                    <td>{{ $founder->email }}</td>
                                    <td>
                                        @if($founder->founder_trial_ends_at)
                                            <span class="{{ $founder->founder_trial_ends_at->isPast() ? 'text-danger' : 'text-success' }} fw-semibold">
                                                {{ $founder->founder_trial_ends_at->format('d M Y') }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($founder->founder_review_completed)
                                            <span class="badge bg-success-transparent text-success">Done</span>
                                        @else
                                            <span class="badge bg-light text-muted">No</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($founder->founder_converted_at)
                                            <span class="badge bg-primary-transparent text-primary">{{ $founder->founder_converted_at->format('d M Y') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $founder->founder_day25_sent_at?->format('d M Y') ?? '-' }}</td>
                                    <td>{{ $founder->founder_day30_sent_at?->format('d M Y') ?? '-' }}</td>
                                    <td><span class="badge bg-secondary-transparent text-secondary">{{ $founder->getTierDisplayName() }}</span></td>
                                    <td>
                                        @if($founder->activated_at === null)
                                            <form action="{{ route('founders.resend-invite', $founder->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-primary">Resend Invite</button>
                                            </form>
                                        @else
                                            <span class="text-muted fs-12">Activated {{ $founder->activated_at->format('d M') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">No founders found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($founders->hasPages())
                    <div class="d-flex justify-content-end mt-4">
                        {{ $founders->withQueryString()->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Founding Member Feedback Analytics & Responses --}}
    <div class="row row-sm mt-3">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Founding Member Feedback Breakdown</h3>
                    <a href="{{ route('founders.feedback.export') }}" class="btn btn-sm btn-primary">
                        <i class="fe fe-download me-1"></i> Export Feedback CSV ({{ $feedbackSummary['total'] ?? 0 }})
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-4 founder-feedback-summary">
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">Submissions</div>
                                <div class="fs-20 fw-bold text-primary">{{ $feedbackSummary['total'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">Avg Overall (1-5)</div>
                                <div class="fs-20 fw-bold">{{ $feedbackSummary['avg_overall'] ?? '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">Avg Clarity (1-5)</div>
                                <div class="fs-20 fw-bold">{{ $feedbackSummary['avg_clarity'] ?? '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">NPS Score</div>
                                <div class="fs-20 fw-bold text-success">{{ $feedbackSummary['nps_score'] !== null ? $feedbackSummary['nps_score'] : '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">Marketing Opt-In</div>
                                <div class="fs-14 fw-semibold mt-1">
                                    Named: {{ $feedbackSummary['consent_named'] ?? 0 }} &middot; Anon: {{ $feedbackSummary['consent_anonymous'] ?? 0 }} &middot; Private: {{ $feedbackSummary['consent_no'] ?? 0 }}
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2 col-6 mb-2">
                            <div class="p-3 border bg-light founder-feedback-stat">
                                <div class="text-muted fs-12">Likely to Subscribe (£25/mo)</div>
                                <div class="fs-20 fw-bold text-info">{{ $feedbackSummary['intent_likely'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered border-bottom w-100">
                            <thead>
                                <tr>
                                    <th>Founder</th>
                                    <th>Background</th>
                                    <th>Overall / Clarity</th>
                                    <th>NPS</th>
                                    <th>£25/mo Intent</th>
                                    <th>Consent</th>
                                    <th>Key Quotes &amp; Improvement</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($feedbackSubmissions ?? [] as $sub)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $sub->user?->name ?? 'Unknown' }}</div>
                                        <div class="text-muted fs-12">{{ $sub->user?->email ?? '' }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $sub->role ?? '-' }}</div>
                                        <div class="text-muted fs-12">{{ $sub->experience ? 'Exp: ' . $sub->experience : '' }}</div>
                                    </td>
                                    <td>{{ $sub->overall ?? $sub->rating ?? '-' }} / {{ $sub->clarity ?? '-' }}</td>
                                    <td>{{ $sub->recommend ?? '-' }}</td>
                                    <td>{{ $sub->subscription_intent ?? '-' }}</td>
                                    <td>
                                        @if($sub->consent === 'named')
                                            <span class="badge bg-success-transparent text-success">Named</span>
                                        @elseif($sub->consent === 'anonymous')
                                            <span class="badge bg-info-transparent text-info">Anonymous</span>
                                        @else
                                            <span class="badge bg-light text-muted">Private</span>
                                        @endif
                                    </td>
                                    <td style="max-width: 340px; white-space: normal;">
                                        @if($sub->learning)
                                            <div class="mb-1"><strong>Harmony:</strong> {{ \Illuminate\Support\Str::limit($sub->learning, 120) }}</div>
                                        @endif
                                        @if($sub->most_valuable)
                                            <div class="mb-1"><strong>Valuable:</strong> {{ \Illuminate\Support\Str::limit($sub->most_valuable, 120) }}</div>
                                        @endif
                                        @if($sub->improvement ?? $sub->feedback)
                                            <div><strong>Improvement:</strong> {{ \Illuminate\Support\Str::limit($sub->improvement ?? $sub->feedback, 140) }}</div>
                                        @endif
                                        @if(!$sub->learning && !$sub->most_valuable && !($sub->improvement ?? $sub->feedback))
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ ($sub->submitted_at ?? $sub->created_at)?->format('d M Y H:i') ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No Founding Member feedback submitted yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(isset($feedbackSubmissions) && $feedbackSubmissions->hasPages())
                    <div class="d-flex justify-content-end mt-3">
                        {{ $feedbackSubmissions->withQueryString()->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .founder-feedback-summary .founder-feedback-stat {
        min-height: 5.25rem;
        height: 100%;
        border-radius: .5rem !important;
        overflow-wrap: anywhere;
    }
</style>
@endpush
