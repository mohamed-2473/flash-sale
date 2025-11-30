@extends('layouts.app')

@section('title', 'Flash Sale Dashboard')

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h1 class="display-4 mb-3">
            <i class="bi bi-lightning-charge-fill text-warning"></i> Flash Sale Dashboard
        </h1>
    </div>
</div>

<!-- Product Status Card -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-box-seam"></i> Product Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="bi bi-archive fs-1 text-primary"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-0">Total Stock</h6>
                                <h3 class="mb-0">{{ $status['stock'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="bi bi-check-circle fs-1 text-success"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-0">Sold</h6>
                                <h3 class="mb-0">{{ $status['sold'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="bi bi-clock-history fs-1 text-warning"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-0">Active Holds</h6>
                                <h3 class="mb-0">{{ $status['active_holds'] }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="bi bi-cart-check fs-1 text-info"></i>
                            </div>
                            <div>
                                <h6 class="text-muted mb-0">Available</h6>
                                <h3 class="mb-0 text-success fw-bold">{{ $status['available'] }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-muted mb-2">Sale Window</h6>
                        <p class="mb-1">
                            <i class="bi bi-calendar-event"></i> 
                            <strong>Starts:</strong> 
                            {{ $status['sale_window']['starts_at'] ? date('M d, Y H:i:s', strtotime($status['sale_window']['starts_at'])) : 'Not set' }}
                        </p>
                        <p class="mb-0">
                            <i class="bi bi-calendar-x"></i> 
                            <strong>Ends:</strong> 
                            {{ $status['sale_window']['ends_at'] ? date('M d, Y H:i:s', strtotime($status['sale_window']['ends_at'])) : 'Not set' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-speedometer2"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <a href="{{ route('holds.create') }}" class="btn btn-flash w-100 mb-3">
                    <i class="bi bi-cart-plus"></i> Create Hold
                </a>
                <a href="{{ route('checkout.index') }}" class="btn btn-outline-primary w-100">
                    <i class="bi bi-bag-check"></i> Checkout
                </a>
            </div>
        </div>
        
        <!-- Availability Progress Bar -->
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Availability</h5>
            </div>
            <div class="card-body">
                @php
                    $percentage = $status['stock'] > 0 ? ($status['available'] / $status['stock']) * 100 : 0;
                @endphp
                <div class="progress mb-2" style="height: 30px;">
                    <div class="progress-bar 
                        @if($percentage > 50) bg-success
                        @elseif($percentage > 25) bg-warning
                        @else bg-danger
                        @endif" 
                        role="progressbar" 
                        style="width: {{ $percentage }}%"
                        aria-valuenow="{{ $percentage }}" 
                        aria-valuemin="0" 
                        aria-valuemax="100">
                        {{ number_format($percentage, 1) }}%
                    </div>
                </div>
                <small class="text-muted">
                    {{ $status['available'] }} of {{ $status['stock'] }} available
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Auto-refresh script -->
@push('scripts')
<script>
    // Auto-refresh every 5 seconds
    setInterval(function() {
        location.reload();
    }, 5000);
</script>
@endpush
@endsection

