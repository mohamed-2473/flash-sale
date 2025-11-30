@extends('layouts.app')

@section('title', 'Create Hold')

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-cart-plus"></i> Create Product Hold</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Reserve a product for 2 minutes. This will reduce the available stock count.
                </p>
                
                <form action="{{ route('holds.store') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label for="product_id" class="form-label">Product ID</label>
                        <input type="number" 
                               class="form-control @error('product_id') is-invalid @enderror" 
                               id="product_id" 
                               name="product_id" 
                               value="1" 
                               required>
                        @error('product_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">Enter the product ID (default: 1)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="user_ref" class="form-label">User Reference</label>
                        <input type="text" 
                               class="form-control @error('user_ref') is-invalid @enderror" 
                               id="user_ref" 
                               name="user_ref" 
                               value="{{ old('user_ref', 'user@example.com') }}" 
                               placeholder="Enter your email or user ID"
                               required>
                        @error('user_ref')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">Your email address or user identifier</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Note:</strong> The hold will expire in 2 minutes. Make sure to complete checkout before it expires!
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-flash btn-lg">
                            <i class="bi bi-cart-plus"></i> Create Hold
                        </button>
                        <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class="card mt-3">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-question-circle"></i> How it works</h6>
            </div>
            <div class="card-body">
                <ol>
                    <li>Enter the product ID and your user reference (email)</li>
                    <li>Click "Create Hold" to reserve the product for 2 minutes</li>
                    <li>The hold reduces available stock count</li>
                    <li>Complete checkout within 2 minutes to convert the hold to an order</li>
                    <li>If the hold expires, the stock becomes available again</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

