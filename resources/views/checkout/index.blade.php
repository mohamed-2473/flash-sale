@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h4 class="mb-0"><i class="bi bi-bag-check"></i> Checkout</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Convert your hold into an order. You need a valid hold ID that hasn't expired.
                </p>
                
                <form action="{{ route('checkout.store') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label for="hold_id" class="form-label">Hold ID</label>
                        <input type="text" 
                               class="form-control @error('hold_id') is-invalid @enderror" 
                               id="hold_id" 
                               name="hold_id" 
                               value="{{ old('hold_id') }}" 
                               placeholder="Enter your hold UUID"
                               required>
                        @error('hold_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">The UUID of the hold you created (e.g., 77d22eb7-073c-4f30-a3b6-c9cc3a4e1b3c)</small>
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
                        <small class="form-text text-muted">Must match the user reference used when creating the hold</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select class="form-select @error('payment_method') is-invalid @enderror" 
                                id="payment_method" 
                                name="payment_method" 
                                required>
                            <option value="">Select payment method</option>
                            <option value="stripe" {{ old('payment_method') == 'stripe' ? 'selected' : '' }}>Stripe</option>
                            <option value="paypal" {{ old('payment_method') == 'paypal' ? 'selected' : '' }}>PayPal</option>
                            <option value="mock" {{ old('payment_method') == 'mock' ? 'selected' : '' }}>Mock (Testing)</option>
                        </select>
                        @error('payment_method')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> 
                        <strong>Important:</strong> 
                        <ul class="mb-0 mt-2">
                            <li>The hold must be valid and not expired</li>
                            <li>The user reference must match the one used when creating the hold</li>
                            <li>An idempotency key will be automatically generated to prevent duplicate orders</li>
                        </ul>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-flash btn-lg">
                            <i class="bi bi-credit-card"></i> Complete Checkout
                        </button>
                        <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Checkout Flow Info -->
        <div class="card mt-3">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-diagram-3"></i> Checkout Process</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center mb-3">
                        <div class="p-3 bg-primary text-white rounded-circle d-inline-block mb-2">
                            <i class="bi bi-1-circle fs-4"></i>
                        </div>
                        <h6>Create Hold</h6>
                        <p class="small text-muted">Reserve product for 2 minutes</p>
                    </div>
                    <div class="col-md-4 text-center mb-3">
                        <div class="p-3 bg-success text-white rounded-circle d-inline-block mb-2">
                            <i class="bi bi-2-circle fs-4"></i>
                        </div>
                        <h6>Checkout</h6>
                        <p class="small text-muted">Convert hold to order</p>
                    </div>
                    <div class="col-md-4 text-center mb-3">
                        <div class="p-3 bg-warning text-white rounded-circle d-inline-block mb-2">
                            <i class="bi bi-3-circle fs-4"></i>
                        </div>
                        <h6>Payment</h6>
                        <p class="small text-muted">Process payment webhook</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

