<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose a new password — Kranti Engineers ERP</title>
    <link rel="stylesheet" href="{{ asset('css/erp-custom.css') }}">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0f172a; padding: 20px; }
        .login-card { background: #fff; border-radius: 16px; width: 100%; max-width: 440px; padding: 28px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1 style="margin-top:0">Choose a new password</h1>
        @if($errors->any())<p style="color:#b91c1c">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="form-group">
                <label class="form-label required">Email</label>
                <input type="email" name="email" class="form-control-erp" required value="{{ old('email', $email) }}">
            </div>
            <div class="form-group">
                <label class="form-label required">New password</label>
                <input type="password" name="password" class="form-control-erp" required minlength="8">
            </div>
            <div class="form-group">
                <label class="form-label required">Confirm password</label>
                <input type="password" name="password_confirmation" class="form-control-erp" required minlength="8">
            </div>
            <button class="btn-erp btn-erp-primary" style="width:100%" type="submit">Update password</button>
        </form>
    </div>
</body>
</html>
