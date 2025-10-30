
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>MGNREGA Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

  <style>
    body {
      background: #f4f6f9;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    .dashboard-container {
      background: #fff;
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      padding: 40px 35px;
      max-width: 950px;
      width: 100%;
    }

    h2 {
      font-weight: 600;
      color: #0d6efd;
      letter-spacing: 0.5px;
    }

    label {
      font-weight: 500;
      color: #333;
    }

    .form-select {
      border-radius: 10px;
    }

    .btn-primary {
      border-radius: 8px;
      padding: 10px 25px;
      font-weight: 500;
    }

    .alert {
      border-radius: 10px;
    }

    footer {
      text-align: center;
      margin-top: 30px;
      font-size: 0.9rem;
      color: #777;
    }
  </style>

</head>

<body>

  <div class="dashboard-container">
    <h2 class="mb-4 text-center">🌾 MGNREGA Data Selection</h2>

    @if (session('error'))
      <div class="alert alert-warning alert-dismissible fade show text-center" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <form action="{{ route('mgnrega.performance') }}" method="GET">
      <div class="row g-4">

        {{-- <div class="col-12 col-md-4">
          <label for="state" class="form-label">Select State</label>
          <select name="state" id="state" class="form-select shadow-sm">
            <option value="">-- Select State --</option>
            @foreach($states as $state)
              <option value="{{ $state->state_name }}">{{ $state->state_name }}</option>
            @endforeach
          </select>
        </div> --}}


<div class="col-12 col-md-4">
  <label for="state" class="form-label">Select State</label>
  <select name="state" id="state" class="form-select shadow-sm">
    <option value="">-- Select State --</option>

    @php
      $hasDetectedState = false;
    @endphp

    @foreach($states as $state)
      @php
        if (strtolower(trim($state->state_name)) == strtolower(trim($detectedState))) {
            $hasDetectedState = true;
        }
      @endphp
      <option value="{{ $state->state_name }}"
        {{ strtolower(trim($state->state_name)) == strtolower(trim($detectedState)) ? 'selected' : '' }}>
        {{ $state->state_name }}
      </option>
    @endforeach

    {{-- If detected state not found in DB --}}
    @if(!$hasDetectedState && $detectedState !== 'Unknown')
      <option value="{{ $detectedState }}" selected disabled>
        {{ $detectedState }} (not in DB)
      </option>
    @endif
  </select>
</div>


        {{-- <div class="col-12 col-md-4">
          <label for="district" class="form-label">Select District</label>
          <select name="district" id="district" class="form-select shadow-sm">
            <option value="">-- Select District --</option>
            @foreach($districts as $district)
              <option value="{{ $district->district_name }}">{{ $district->district_name }}</option>
            @endforeach
          </select>
        </div> --}}


<div class="col-12 col-md-4">
  <label for="district" class="form-label">Select District</label>
  <select name="district" id="district" class="form-select shadow-sm">
    <option value="">-- Select District --</option>

    @php
      $hasDetectedCity = false;
    @endphp

    @foreach($districts as $district)
      @php
        if (strtolower(trim($district->district_name)) == strtolower(trim($city))) {
            $hasDetectedCity = true;
        }
      @endphp
      <option value="{{ $district->district_name }}"
        {{ strtolower(trim($district->district_name)) == strtolower(trim($city)) ? 'selected' : '' }}>
        {{ $district->district_name }}
      </option>
    @endforeach

    {{-- If detected city not found in DB --}}
    @if(!$hasDetectedCity && $city !== 'Unknown')
      <option value="{{ $city }}" selected disabled>
        {{ $city }} (not in DB)
      </option>

    @endif
  </select>
</div>


        <div class="col-12 col-md-4">
          <label for="year" class="form-label">Select Financial Year</label>
          <select name="year" id="year" class="form-select shadow-sm">
            <option value="">-- Select Year --</option>
            @foreach($years as $year)
              <option value="{{ $year->fin_year }}">{{ $year->fin_year }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="text-center mt-5">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-graph-up"></i> View Data
        </button>
      </div>
    </form>

        {{-- <footer>
        <p class="mt-4 mb-0">Developed for <strong>MGNREGA Dashboard</strong> | © {{ date('Y') }}</p>
        @if ($state !== 'Unknown')
<p>Detected District: {{ $city }}</p>
<p>Detected State: {{ $detectedState }}</p>
@endif
        </footer> --}}
  </div>


  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
  $(document).ready(function() {
    $('#state').on('change', function() {
      let state = $(this).val();
      $('#district').empty().append('<option value="">-- Select District --</option>');

      if (state) {
        $.get('/get-districts', { state: state }, function(data) {
          data.forEach(d => {
            $('#district').append(`<option value="${d.district_name}">${d.district_name}</option>`);
          });
        });
      }
    });
  });
  </script>


</body>
</html>
