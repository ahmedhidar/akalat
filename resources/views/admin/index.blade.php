@extends('admin.admin_dashboard')
@section('admin')

<div class="page-content">
    <div class="container-fluid">

        <!-- start page title -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0 font-size-18">Dashboard</h4>

                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Dashboard</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>

                </div>
            </div>
        </div>
        <!-- end page title -->

        <div class="row">
            <div class="col-xl-3 col-md-6">
                <!-- card -->
                <div class="card card-h-100">
                    <!-- card body -->
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-6">
                                <span class="text-muted mb-3 lh-1 d-block text-truncate">Revenue</span>
                                <h4 class="mb-3">
                                    $<span class="counter-value" data-target="{{ number_format($kpis['totalRevenue'],2,'.','') }}">0</span>
                                </h4>
                            </div>

                            <div class="col-6">
                                <div id="mini-chart1" data-colors='["#5156be"]' class="apex-charts mb-2"></div>
                            </div>
                        </div>
                        <div class="text-nowrap">
                            <span class="badge bg-success-subtle text-success">${{ number_format(max($kpis['todayRevenue'] - $kpis['lastWeekRevenue'],0),2) }}</span>
                            <span class="ms-1 text-muted font-size-13">Today vs last week</span>
                        </div>
                    </div><!-- end card body -->
                </div><!-- end card -->
            </div><!-- end col -->

            <div class="col-xl-3 col-md-6">
                <!-- card -->
                <div class="card card-h-100">
                    <!-- card body -->
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-6">
                                <span class="text-muted mb-3 lh-1 d-block text-truncate">Total Orders</span>
                                <h4 class="mb-3">
                                    <span class="counter-value" data-target="{{ $kpis['ordersCount'] }}">0</span>
                                </h4>
                            </div>
                            <div class="col-6">
                                <div id="mini-chart2" data-colors='["#5156be"]' class="apex-charts mb-2"></div>
                            </div>
                        </div>
                        <div class="text-nowrap">
                            <span class="badge bg-danger-subtle text-danger">-29 Trades</span>
                            <span class="ms-1 text-muted font-size-13">Since last week</span>
                        </div>
                    </div><!-- end card body -->
                </div><!-- end card -->
            </div><!-- end col-->

            <div class="col-xl-3 col-md-6">
                <!-- card -->
                <div class="card card-h-100">
                    <!-- card body -->
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-6">
                                <span class="text-muted mb-3 lh-1 d-block text-truncate">Total Sales</span>
                                <h4 class="mb-3">
                                    $<span class="counter-value" data-target="{{ number_format($kpis['totalOrderAmount'],2,'.','') }}">0</span>
                                </h4>
                            </div>
                            <div class="col-6">
                                <div id="mini-chart3" data-colors='["#5156be"]' class="apex-charts mb-2"></div>
                            </div>
                        </div>
                        <div class="text-nowrap">
                            <span class="badge bg-success-subtle text-success">+ $2.8k</span>
                            <span class="ms-1 text-muted font-size-13">Since last week</span>
                        </div>
                    </div><!-- end card body -->
                </div><!-- end card -->
            </div><!-- end col -->

            <div class="col-xl-3 col-md-6">
                <!-- card -->
                <div class="card card-h-100">
                    <!-- card body -->
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-6">
                                <span class="text-muted mb-3 lh-1 d-block text-truncate">Invested Ratio</span>
                                <h4 class="mb-3">
                                    <span class="counter-value" data-target="{{ $series['investedPercent'] }}">0</span>%
                                </h4>
                            </div>
                            <div class="col-6">
                                <div id="mini-chart4" data-colors='["#5156be"]' class="apex-charts mb-2"></div>
                            </div>
                        </div>
                        <div class="text-nowrap">
                            <span class="badge bg-success-subtle text-success">+2.95%</span>
                            <span class="ms-1 text-muted font-size-13">Since last week</span>
                        </div>
                    </div><!-- end card body -->
                </div><!-- end card -->
            </div><!-- end col -->    
        </div><!-- end row-->

        <div class="row">
            <div class="col-xl-5">
                <!-- card -->
                <div class="card card-h-100">
                    <!-- card body -->
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center mb-4">
                            <h5 class="card-title me-2">Top Restaurants by Sales</h5>
                            <div class="ms-auto">
                                <div>
                                    <button type="button" class="btn btn-soft-secondary btn-sm">
                                        ALL
                                    </button>
                                    <button type="button" class="btn btn-soft-primary btn-sm">
                                        1M
                                    </button>
                                    <button type="button" class="btn btn-soft-secondary btn-sm">
                                        6M
                                    </button>
                                    <button type="button" class="btn btn-soft-secondary btn-sm">
                                        1Y
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-sm">
                                <div id="wallet-balance" data-colors='["#777aca", "#5156be", "#a8aada"]' class="apex-charts" data-series='@json($series["walletDistribution"])' data-labels='@json($series["walletLabels"])'></div>
                            </div>
                            <div class="col-sm align-self-center">
                                <div class="mt-4 mt-sm-0">
                                    @php
                                        $labels = $series['walletLabels'];
                                        $shares = $series['walletDistribution'];
                                        $colors = ['text-success','text-primary','text-info'];
                                    @endphp
                                    @foreach([0,1,2] as $i)
                                    <div class="{{ $i === 0 ? '' : 'mt-4 pt-2' }}">
                                        <p class="mb-2"><i class="mdi mdi-circle align-middle font-size-10 me-2 {{ $colors[$i] }}"></i> {{ $labels[$i] ?? 'N/A' }}</p>
                                        <h6>{{ $shares[$i] ?? 0 }}% of sales</h6>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- end card -->
            </div>
            <!-- end col -->
            <div class="col-xl-7">
                <div class="row">
                    <div class="col-xl-8">
                        <!-- card -->
                        <div class="card card-h-100">
                            <!-- card body -->
                            <div class="card-body">
                                <div class="d-flex flex-wrap align-items-center mb-4">
                                    <h5 class="card-title me-2">Fulfillment Overview (30 days)</h5>
                                    <div class="ms-auto">
                                        <select class="form-select form-select-sm">
                                            <option value="MAY" selected="">May</option>
                                            <option value="AP">April</option>
                                            <option value="MA">March</option>
                                            <option value="FE">February</option>
                                            <option value="JA">January</option>
                                            <option value="DE">December</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row align-items-center">
                                    <div class="col-sm">
                                        <div id="invested-overview" data-colors='["#5156be", "#34c38f"]' class="apex-charts" data-percent='{{ $series["investedPercent"] }}'></div>
                                    </div>
                                    <div class="col-sm align-self-center">
                                        <div class="mt-4 mt-sm-0">
                                            <p class="mb-1">Delivered Orders</p>
                                            <h4>{{ $aux['delivered30'] }} / {{ $aux['total30'] }}</h4>

                                            <p class="text-muted mb-4"> Completion rate over last 30 days <i class="mdi mdi-arrow-up ms-1 text-success"></i></p>

                                            <div class="row g-0">
                                                <div class="col-6">
                                                    <div>
                                                        <p class="mb-2 text-muted text-uppercase font-size-11">Income</p>
                                                        <h5 class="fw-medium">$ 2632.46</h5>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div>
                                                        <p class="mb-2 text-muted text-uppercase font-size-11">Expenses</p>
                                                        <h5 class="fw-medium">-$ 924.38</h5>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-2">
                                                <a href="#" class="btn btn-primary btn-sm">View more <i class="mdi mdi-arrow-right ms-1"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end col -->

                    <div class="col-xl-4">
                        <!-- card -->
                        <div class="card bg-primary text-white shadow-primary card-h-100">
                            <!-- card body -->
                            <div class="card-body p-0">
                                <div id="carouselExampleCaptions" class="carousel slide text-center widget-carousel" data-bs-ride="carousel">
                                    <div class="carousel-inner">
                                        @forelse($latestReviews as $idx => $rev)
                                        <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                                            <div class="text-center p-4">
                                                <div class="avatar-md m-auto">
                                                    <span class="avatar-title rounded-circle bg-light-subtle text-white font-size-24">
                                                        <i class="mdi mdi-account"></i>
                                                    </span>
                                                </div>
                                                <h4 class="mt-3 lh-base fw-normal text-white"><b>{{ $rev->client->name ?? 'Restaurant' }}</b> review</h4>
                                                <p class="text-white-50 font-size-13">"{{ \Illuminate\Support\Str::limit($rev->comment, 120) }}" — {{ $rev->user->name ?? 'User' }} ({{ $rev->rating }}/5)</p>
                                            </div>
                                        </div>
                                        @empty
                                        <div class="carousel-item active">
                                            <div class="text-center p-4">
                                                <h4 class="mt-3 lh-base fw-normal text-white">No recent reviews</h4>
                                            </div>
                                        </div>
                                        @endforelse
                                    </div>
                                    <div class="carousel-indicators carousel-indicators-rounded">
                                        @for($i=0;$i<max(count($latestReviews),1);$i++)
                                            <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="{{ $i }}" class="{{ $i===0?'active':'' }}" aria-current="true" aria-label="Slide {{ $i+1 }}"></button>
                                        @endfor
                                    </div>
                                </div>
                                <!-- end carousel -->
                            </div>
                            <!-- end card body -->
                        </div>
                        <!-- end card -->
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->
            </div>
            <!-- end col -->
        </div> <!-- end row-->

        
    </div>
    <!-- container-fluid -->
</div>

@push('page_scripts')
<script>
    function getChartColorsArray(selector){
        var colors = document.querySelector(selector).getAttribute('data-colors');
        colors = JSON.parse(colors);
        return colors.map(function(value){
            var newValue = value.replace(' ','');
            if(newValue.indexOf('--') !== -1){
                var style = getComputedStyle(document.documentElement);
                return style.getPropertyValue(newValue) || undefined;
            } else {
                return newValue;
            }
        });
    }

    // Mini charts use monthlyRevenue and monthlyOrders
    document.addEventListener('DOMContentLoaded', function(){
        var revenueSeries = @json($series['monthlyRevenue']);
        var ordersSeries = @json($series['monthlyOrders']);
        var mini1Colors = getChartColorsArray('#mini-chart1');
        var chart1 = new ApexCharts(document.querySelector('#mini-chart1'), {
            series: [{ data: revenueSeries }],
            chart: { type: 'line', height: 50, sparkline: { enabled: true } },
            colors: mini1Colors, stroke: { curve: 'smooth', width: 2 },
            tooltip: { fixed: { enabled: false }, x: { show:false }, y: { title: { formatter: function(){ return '' } } }, marker: { show:false } }
        });
        chart1.render();

        var mini2Colors = getChartColorsArray('#mini-chart2');
        var chart2 = new ApexCharts(document.querySelector('#mini-chart2'), {
            series: [{ data: ordersSeries }],
            chart: { type: 'line', height: 50, sparkline: { enabled: true } },
            colors: mini2Colors, stroke: { curve: 'smooth', width: 2 },
            tooltip: { fixed: { enabled: false }, x: { show:false }, y: { title: { formatter: function(){ return '' } } }, marker: { show:false } }
        });
        chart2.render();

        var mini3Colors = getChartColorsArray('#mini-chart3');
        var chart3 = new ApexCharts(document.querySelector('#mini-chart3'), {
            series: [{ data: revenueSeries }],
            chart: { type: 'line', height: 50, sparkline: { enabled: true } },
            colors: mini3Colors, stroke: { curve: 'smooth', width: 2 },
            tooltip: { fixed: { enabled: false }, x: { show:false }, y: { title: { formatter: function(){ return '' } } }, marker: { show:false } }
        });
        chart3.render();

        var mini4Colors = getChartColorsArray('#mini-chart4');
        var chart4 = new ApexCharts(document.querySelector('#mini-chart4'), {
            series: [{ data: ordersSeries }],
            chart: { type: 'line', height: 50, sparkline: { enabled: true } },
            colors: mini4Colors, stroke: { curve: 'smooth', width: 2 },
            tooltip: { fixed: { enabled: false }, x: { show:false }, y: { title: { formatter: function(){ return '' } } }, marker: { show:false } }
        });
        chart4.render();

        // Wallet distribution pie
        var wallet = document.querySelector('#wallet-balance');
        var walletSeries = JSON.parse(wallet.getAttribute('data-series'));
        var walletLabels = JSON.parse(wallet.getAttribute('data-labels'));
        var walletColors = getChartColorsArray('#wallet-balance');
        var walletChart = new ApexCharts(wallet, {
            series: walletSeries,
            chart: { width: 227, height: 227, type: 'pie' },
            labels: walletLabels,
            colors: walletColors,
            stroke: { width: 0 }, legend: { show:false },
            responsive: [{ breakpoint: 480, options: { chart: { width: 200 } } }]
        });
        walletChart.render();

        // Invested overview radial
        var invested = document.querySelector('#invested-overview');
        var investedPercent = parseFloat(invested.getAttribute('data-percent')) || 0;
        var investedColors = getChartColorsArray('#invested-overview');
        var investedChart = new ApexCharts(invested, {
            chart: { height: 270, type: 'radialBar', offsetY: -10 },
            plotOptions: { radialBar: { startAngle: -130, endAngle: 130, dataLabels: { name: { show:false }, value: { offsetY: 10, fontSize: '18px', formatter: function(val){ return val + '%' } } } } },
            colors: [investedColors[0]],
            fill: { type: 'gradient', gradient: { shade:'dark', type:'horizontal', gradientToColors:[investedColors[1]], shadeIntensity: .15, inverseColors:false, opacityFrom:1, opacityTo:1, stops:[20,60] } },
            stroke: { dashArray: 4 }, legend: { show:false }, series: [investedPercent], labels: ['Invested']
        });
        investedChart.render();
    });
</script>
@endpush
@endsection