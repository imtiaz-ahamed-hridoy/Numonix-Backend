@extends('backend.app')

@section('title', 'User Analytics')

@section('content')
    {{-- PAGE-HEADER --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">User & Guest Analytics</h1>
            <p class="text-muted">Comprehensive user behavior, engagement, and conversion insights</p>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">User Analytics</li>
            </ol>
        </div>
    </div>
    {{-- PAGE-HEADER --}}

    {{-- OVERVIEW STAT CARDS --}}
    <div class="row">
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-primary">{{ $overview['guest_sessions_today'] }}</h4>
                    <p class="text-muted fs-12 mb-0">Guest Sessions Today</p>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-info">{{ $overview['guest_sessions_week'] }}</h4>
                    <p class="text-muted fs-12 mb-0">Guest Sessions This Week</p>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-success">{{ $overview['guest_sessions_month'] }}</h4>
                    <p class="text-muted fs-12 mb-0">Guest Sessions This Month</p>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-warning">{{ $overview['unique_visitors_today'] }}</h4>
                    <p class="text-muted fs-12 mb-0">Unique Visitors Today</p>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-purple">{{ $overview['avg_pages_per_session'] }}</h4>
                    <p class="text-muted fs-12 mb-0">Avg Pages/Session</p>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6">
            <div class="card overflow-hidden">
                <div class="card-body p-3">
                    <h4 class="mb-1 fw-semibold text-danger">{{ $overview['lock_hit_rate'] }}%</h4>
                    <p class="text-muted fs-12 mb-0">Lock Hit Rate</p>
                </div>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW 1: Daily Sessions + User Tier Distribution --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header border-bottom" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 class="card-title">Daily Sessions (30 Days)</h3>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary chart-range-btn" data-days="7">7D</button>
                        <button type="button" class="btn btn-primary chart-range-btn active" data-days="30">30D</button>
                        <button type="button" class="btn btn-outline-primary chart-range-btn" data-days="60">60D</button>
                        <button type="button" class="btn btn-outline-primary chart-range-btn" data-days="90">90D</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="dailySessionsChart" style="height:320px;"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">User Tier Distribution</h3>
                </div>
                <div class="card-body">
                    <div id="tierDistributionChart" style="height:320px;"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- CHARTS ROW 2: Conversion Funnel + Registration Trend --}}
    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">Conversion Funnel (30 Days)</h3>
                </div>
                <div class="card-body">
                    <div class="row text-center mb-3">
                        <div class="col-4">
                            <h5 class="fw-semibold text-primary">{{ $funnel['guest_sessions'] }}</h5>
                            <small class="text-muted">Guest Sessions</small>
                        </div>
                        <div class="col-4">
                            <h5 class="fw-semibold text-success">{{ $funnel['new_registrations'] }}</h5>
                            <small class="text-muted">New Registrations</small>
                        </div>
                        <div class="col-4">
                            <h5 class="fw-semibold text-warning">{{ $funnel['conversion_rate'] }}%</h5>
                            <small class="text-muted">Conversion Rate</small>
                        </div>
                    </div>
                    <div id="conversionFunnelChart" style="height:250px;"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">Registration Trend (30 Days)</h3>
                </div>
                <div class="card-body">
                    <div id="registrationTrendChart" style="height:300px;"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ACTIVITY BY TIER --}}
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">Activity by User Tier (30 Days)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Tier</th>
                                    <th>Total Requests</th>
                                    <th>Unique Sessions</th>
                                    <th>Avg Requests/Session</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activityByTier as $tier)
                                    <tr>
                                        <td>
                                            <span class="badge bg-{{ match($tier['tier']) {
                                                'guest' => 'secondary',
                                                'free' => 'warning',
                                                'tier_1' => 'success',
                                                'tier_2' => 'primary',
                                                default => 'light'
                                            } }}">
                                                {{ ucfirst(str_replace('_', ' ', $tier['tier'])) }}
                                            </span>
                                        </td>
                                        <td>{{ number_format($tier['total_requests']) }}</td>
                                        <td>{{ number_format($tier['unique_sessions']) }}</td>
                                        <td>{{ $tier['unique_sessions'] > 0 ? round($tier['total_requests'] / $tier['unique_sessions'], 1) : 0 }}</td>
                                    </tr>
                                @endforeach
                                @if(empty($activityByTier))
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No activity data yet. Data will appear as users access the API.</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CONTENT ENGAGEMENT & LOCKED CONTENT TABLES --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">Most Popular Content (30 Days)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom" id="engagementTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Content</th>
                                    <th>Type</th>
                                    <th>Total Views</th>
                                    <th>Unique Viewers</th>
                                    <th>Guest Views</th>
                                    <th>Auth Views</th>
                                    <th>Lock Hits</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($contentEngagement as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $item['title'] ?? "#{$item['content_id']}" }}</td>
                                        <td>
                                            <span class="badge bg-{{ match($item['content_type']) {
                                                'learning' => 'primary',
                                                'ear_training' => 'info',
                                                'quiz' => 'warning',
                                                default => 'secondary'
                                            } }}-transparent">
                                                {{ ucfirst(str_replace('_', ' ', $item['content_type'])) }}
                                            </span>
                                        </td>
                                        <td><strong>{{ number_format($item['total_views']) }}</strong></td>
                                        <td>{{ number_format($item['unique_viewers']) }}</td>
                                        <td>{{ number_format($item['guest_views']) }}</td>
                                        <td>{{ number_format($item['auth_views']) }}</td>
                                        <td>
                                            @if($item['locked_hits'] > 0)
                                                <span class="text-danger fw-semibold">{{ $item['locked_hits'] }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No engagement data yet</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header border-bottom">
                    <h3 class="card-title">Top Locked Content (Bounced)</h3>
                    <p class="text-muted fs-13 mb-0 ms-2">Content users tried but couldn't access</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-nowrap border-bottom" id="lockedTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Content</th>
                                    <th>Type</th>
                                    <th>Attempts</th>
                                    <th>Unique Users</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topLocked as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $item['title'] ?? "#{$item['content_id']}" }}</td>
                                        <td>
                                            <span class="badge bg-{{ match($item['content_type']) {
                                                'learning' => 'primary',
                                                'ear_training' => 'info',
                                                'quiz' => 'warning',
                                                default => 'secondary'
                                            } }}-transparent">
                                                {{ ucfirst(str_replace('_', ' ', $item['content_type'])) }}
                                            </span>
                                        </td>
                                        <td><span class="text-danger fw-semibold">{{ number_format($item['locked_attempts']) }}</span></td>
                                        <td>{{ number_format($item['unique_users']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No locked content hits yet</td>
                                    </tr>
                                @endforelse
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
    $(document).ready(function() {
        // ---------- Daily Sessions Chart ----------
        var dailySessionsData = @json($dailySessions);

        var dailySessionsOptions = {
            chart: {
                type: 'area',
                height: 320,
                toolbar: { show: true },
                zoom: { enabled: true }
            },
            series: [
                { name: 'Guest Sessions', data: dailySessionsData.guest_sessions },
                { name: 'Auth Sessions', data: dailySessionsData.auth_sessions },
            ],
            xaxis: {
                categories: dailySessionsData.dates,
                labels: {
                    rotate: -45,
                    formatter: function(val) {
                        if (!val) return '';
                        var d = new Date(val);
                        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    }
                },
                tickAmount: 10
            },
            yaxis: { title: { text: 'Sessions' }, min: 0 },
            colors: ['#6c5ce7', '#00b894'],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.1 } },
            stroke: { curve: 'smooth', width: 2 },
            tooltip: { x: { format: 'MMM dd, yyyy' } },
            dataLabels: { enabled: false },
            legend: { position: 'top' }
        };

        var dailySessionsChart = new ApexCharts(document.querySelector("#dailySessionsChart"), dailySessionsOptions);
        dailySessionsChart.render();

        // ---------- User Tier Distribution Chart ----------
        var tierData = @json($tierDistribution);

        var tierOptions = {
            chart: { type: 'donut', height: 320 },
            series: [tierData.free, tierData.tier_1, tierData.tier_2],
            labels: ['Free Tier', 'Tier 1 (Subscribed)', 'Tier 2 (Premium)'],
            colors: ['#ffa502', '#2ed573', '#3742fa'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Users',
                                fontSize: '14px',
                                fontWeight: 600,
                            }
                        }
                    }
                }
            },
            legend: { position: 'bottom' },
            responsive: [{ breakpoint: 480, options: { chart: { height: 280 }, legend: { position: 'bottom' } } }]
        };

        var tierChart = new ApexCharts(document.querySelector("#tierDistributionChart"), tierOptions);
        tierChart.render();

        // ---------- Conversion Funnel Chart ----------
        var funnelData = @json($funnel);

        var funnelOptions = {
            chart: { type: 'bar', height: 250, toolbar: { show: false } },
            series: [{
                name: 'Users',
                data: [funnelData.guest_sessions, funnelData.total_registered, funnelData.subscribed_users]
            }],
            xaxis: { categories: ['Guest Sessions', 'Registered Users', 'Subscribed Users'] },
            colors: ['#6c5ce7'],
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    distributed: true,
                    horizontal: false,
                }
            },
            fill: {
                type: 'gradient',
                gradient: { shade: 'dark', type: 'vertical', shadeIntensity: 0.3, gradientToColors: ['#a29bfe', '#00b894', '#fdcb6e'], inverseColors: false, opacityFrom: 0.9, opacityTo: 0.7 }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) { return val.toLocaleString(); },
                style: { fontSize: '13px', fontWeight: 600 }
            },
            legend: { show: false },
        };

        var funnelChart = new ApexCharts(document.querySelector("#conversionFunnelChart"), funnelOptions);
        funnelChart.render();

        // ---------- Registration Trend Chart ----------
        var regData = @json($registrationTrend);

        var regOptions = {
            chart: { type: 'bar', height: 300, toolbar: { show: true } },
            series: [{ name: 'New Registrations', data: regData.counts }],
            xaxis: {
                categories: regData.dates,
                labels: {
                    rotate: -45,
                    formatter: function(val) {
                        if (!val) return '';
                        var d = new Date(val);
                        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    }
                },
                tickAmount: 10
            },
            yaxis: { title: { text: 'Registrations' }, min: 0 },
            colors: ['#00b894'],
            plotOptions: { bar: { borderRadius: 4 } },
            dataLabels: { enabled: false },
        };

        var regChart = new ApexCharts(document.querySelector("#registrationTrendChart"), regOptions);
        regChart.render();

        // ---------- Date Range Buttons ----------
        $('.chart-range-btn').on('click', function() {
            var days = $(this).data('days');
            var btn = $(this);

            $('.chart-range-btn').removeClass('btn-primary active').addClass('btn-outline-primary');
            btn.removeClass('btn-outline-primary').addClass('btn-primary active');

            $.ajax({
                url: "{{ route('guest-analytics.chart-data') }}",
                data: { days: days },
                success: function(resp) {
                    // Update daily sessions chart
                    dailySessionsChart.updateOptions({
                        xaxis: { categories: resp.daily_sessions.dates }
                    });
                    dailySessionsChart.updateSeries([
                        { name: 'Guest Sessions', data: resp.daily_sessions.guest_sessions },
                        { name: 'Auth Sessions', data: resp.daily_sessions.auth_sessions },
                    ]);

                    // Update registration trend
                    regChart.updateOptions({
                        xaxis: { categories: resp.registration_trend.dates }
                    });
                    regChart.updateSeries([{ name: 'New Registrations', data: resp.registration_trend.counts }]);

                    // Update tier distribution
                    tierChart.updateSeries([resp.tier_distribution.free, resp.tier_distribution.tier_1, resp.tier_distribution.tier_2]);
                },
                error: function() {
                    toastr.error('Failed to load chart data');
                }
            });
        });

        // ---------- Initialize DataTables ----------
        if ($('#engagementTable tbody tr').length > 1 || ($('#engagementTable tbody tr').length === 1 && !$('#engagementTable tbody tr td[colspan]').length)) {
            $('#engagementTable').DataTable({
                order: [[3, 'desc']],
                pageLength: 10,
                responsive: true,
            });
        }

        if ($('#lockedTable tbody tr').length > 1 || ($('#lockedTable tbody tr').length === 1 && !$('#lockedTable tbody tr td[colspan]').length)) {
            $('#lockedTable').DataTable({
                order: [[3, 'desc']],
                pageLength: 10,
                responsive: true,
            });
        }
    });
</script>
@endpush
