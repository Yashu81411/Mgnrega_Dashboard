<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $performance->district_name }} Performance - MGNREGA</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
 /* Default: no layout override — Bootstrap handles stacking on small screens */
.equal-row {
    /* keep default (do not force flex on mobile) */
}

/* Equal height only for desktop/tablet (>= md) */
@media (min-width: 768px) {
    .equal-row {
        display: flex;
        flex-wrap: wrap;
    }

    /* Make each column behave as a flex child so cards equalize height */
    .equal-row > .col-12,
    .equal-row > [class*="col-"] {
        display: flex;
    }

    .equal-row .card {
        flex: 1;
        height: 100%;
    }
}

/* Small mobile spacing */
@media (max-width: 767px) {
    .card {
        margin-bottom: 1rem;
    }
}

/* Responsive fix for filter form */
@media (max-width: 576px) {
  form.d-flex.gap-2 {
    flex-direction: column;
    align-items: stretch;
  }

  form.d-flex.gap-2 select,
  form.d-flex.gap-2 button {
    width: 100% !important;
    max-width: 100% !important;
  }
}

</style>


</head>

<body class="bg-light p-4">

    <div class="container bg-white p-4 rounded shadow-sm">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>MGNREGA Performance - {{ $performance->district_name }}</h2>
            <a href="{{ route('index') }}" class="btn btn-secondary">← </a>
        </div>
        <form method="GET" action="{{ route('showPerformance', $performance->district_id) }}"
            class="mb-4 d-flex gap-2">
            <select name="month" class="form-select">
                <option value="">All Months</option>
                @foreach (['Jan', 'Feb', 'March', 'April', 'May', 'June', 'July', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $m)
                    <option value="{{ $m }}" {{ request('month') == $m ? 'selected' : '' }}>
                        {{ $m }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
        <p><strong>State:</strong> {{ $performance->state_name }}</p>
        <p><strong>Financial Year:</strong> {{ $performance->fin_year }}</p>


        <div class="row g-4 mt-4 equal-row">
        <div class="col-12 col-md-4">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h5>Completed Projects</h5>
                    <h3 class="text-primary">{{ $performance->completed_projects }}%</h3>
                    <p class="text-muted small">Completed out of total works taken up</p>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h5>Average Days of Employment</h5>
                    <h3 class="text-secondary">{{ $performance->avg_days }}</h3>
                    <p class="text-muted small">Average days of work provided per household</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>Budget Utilization</h5>
                    <h3 class="text-danger">{{ $performance->budget_utilized }}%</h3>
                    <p class="text-muted small mb-1">Approved Budget: ₹{{ number_format($performance->budget, 2) }}</p>
                    <p class="text-muted small mb-1">Total Expenditure:
                        ₹{{ number_format($performance->expenditure, 2) }}</p>
                    <p class="text-muted small mb-2">Remaining:
                        ₹{{ number_format($performance->remaining_budget, 2) }}</p>

                    {{-- <div class="progress">
              <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $performance->budget_utilized }}%" aria-valuenow="{{ $performance->budget_utilized }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div> --}}
                </div>
            </div>
        </div>
    </div>

        <div class="row g-4 mt-4 equal-row">
            <div class="col-12 col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <div id="jobcard_donut"></div>
                        <p class="text-muted small">
                            {{ number_format(($performance->households_worked / $performance->job_cards) * 100, 2) }}%
                            of
                            families with jobcards got employment.
                        </p>

                    </div>
                </div>
            </div>

            <!-- 📊 Active Workers vs Individuals Worked -->
            <div class="col-12 col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <div id="active_vs_individuals"></div>
                        <p class="text-muted small">
                            {{ number_format(($performance->individuals_worked / $performance->active_workers) * 100, 2) }}%
                            of active workers actually got employment.
                        </p>

                    </div>
                </div>
            </div>

                        <div class="col-12 col-md-4">
                <div class="card text-center shadow-sm">
                    <div class="card-body">
                        <h5>💰 Payments on Time </h5>
                        <div id="paymentGauge" style="max-width: 250px; margin: auto;"></div>
                        <div id="emojiStatus" class="mt-2 fw-bold fs-5"></div>
                        <p class="text-muted small">Payments made within 15 days</p>
                    </div>
                </div>
            </div>

        </div>



        <div class="mt-5">
        </div>
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const value = {{ $performance->payments_on_time }};
                const color = value >= 80 ? '#28a745' : value >= 50 ? '#ffc107' : '#dc3545';
                const emoji = value >= 80 ? '😊 Excellent' : value >= 50 ? '🙂 Average' : '😟 Poor';

                // Update emoji label
                document.getElementById("emojiStatus").innerText = emoji;
                document.getElementById("emojiStatus").style.color = color;

                // Apex Chart configuration
                const options = {
                    chart: {
                        type: 'radialBar',
                        height: 250,
                        sparkline: {
                            enabled: true
                        }
                    },
                    series: [value],
                    colors: [color],
                    plotOptions: {
                        radialBar: {
                            hollow: {
                                size: '60%'
                            },
                            track: {
                                background: '#e9ecef'
                            },
                            dataLabels: {
                                name: {
                                    show: true,
                                    text: 'On-Time',
                                    fontSize: '14px',
                                    offsetY: 20
                                },
                                value: {
                                    show: true,
                                    fontSize: '22px',
                                    fontWeight: 'bold',
                                    formatter: (v) => v.toFixed(1) + '%'
                                }
                            }
                        }
                    },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shade: 'light',
                            type: 'horizontal',
                            gradientToColors: [color],
                            stops: [0, 100]
                        }
                    },
                    stroke: {
                        lineCap: 'round'
                    },
                    labels: ['']
                };

                const chart = new ApexCharts(document.querySelector("#paymentGauge"), options);
                chart.render();
            });
        </script>
        <script>
            var totalJobcards = {{ $performance->job_cards }};
            var worked = {{ $performance->households_worked }};
            var notWorked = totalJobcards - worked;

            var options = {
                chart: {
                    type: 'donut',
                    height: 350
                },
                series: [worked, notWorked],
                labels: ['Worked', 'Not Worked'],
                colors: ['#00E396', '#FF4560'],
                title: {
                    text: '🏠 Families with Employment vs Without',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                },
                legend: {
                    position: 'bottom'
                },
                dataLabels: {
                    formatter: (val) => val.toFixed(1) + '%'
                }
            };

            var chart = new ApexCharts(document.querySelector("#jobcard_donut"), options);
            chart.render();
        </script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                var options = {
                    chart: {
                        type: 'bar',
                        height: 350,
                        toolbar: {
                            show: false
                        }
                    },
                    series: [{
                        name: 'Workers',
                        data: [{{ $performance->active_workers }}, {{ $performance->individuals_worked }}]
                    }],
                    xaxis: {
                        categories: ['Active Workers', 'Individuals Worked'],
                        labels: {
                            style: {
                                fontSize: '14px'
                            }
                        }
                    },
                    colors: ['#008FFB', '#00E396'],
                    dataLabels: {
                        enabled: true,
                        style: {
                            fontSize: '13px'
                        },
                        formatter: function(val) {
                            return new Intl.NumberFormat().format(val);
                        }
                    },
                    title: {
                        text: '🧑 Active Workers vs Individuals Worked',
                        align: 'center',
                        style: {
                            fontSize: '18px',
                            fontWeight: 'bold'
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Number of Workers'
                        },
                        labels: {
                            formatter: function(val) {
                                return new Intl.NumberFormat().format(val);
                            }
                        }
                    },
                    grid: {
                        borderColor: '#f1f1f1'
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return new Intl.NumberFormat().format(val) + ' workers';
                            }
                        }
                    }
                };

                var chart = new ApexCharts(document.querySelector("#active_vs_individuals"), options);
                chart.render();
            });
        </script>



</body>

</html>
