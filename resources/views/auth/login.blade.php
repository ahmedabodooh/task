@extends('layouts.app')
@section('title', 'Login - Ahmed Abo Dooh')

@section('content')
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <h1>Ahmed Abo Dooh</h1>
            <p>Subscription Lifecycle Engine</p>
        </div>

        <form onsubmit="handleLogin(event)">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" id="login-email" class="form-control" placeholder="Enter your email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="login-password" class="form-control" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="/register">Create Account</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    if (isLoggedIn()) window.location.href = '/dashboard';
</script>
@endsection
