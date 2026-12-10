<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot password — Kranti Engineers ERP</title>
    <link rel="stylesheet" href="{{ asset('css/erp-custom.css') }}">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0f172a; padding: 20px; }
        .login-card { background: #fff; border-radius: 16px; width: 100%; max-width: 440px; padding: 28px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1 style="margin-top:0">Reset password</h1>
        <p style="color:#64748b">Enter the email on your user account. The reset link is emailed from this server.</p>
        @if(session('status'))<p style="color:#047857">{{ session('status') }}</p>@endif
        @if($errors->any())<p style="color:#b91c1c">{{ $errors->first() }}</p>@endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="form-group">
                <label class="form-label required" for="email">Email</label>
                <input id="email" type="email" name="email" class="form-control-erp" required value="{{ old('email') }}">
            </div>
            <button class="btn-erp btn-erp-primary" style="width:100%" type="submit">Email reset link</button>
        </form>
        <p style="margin-top:16px"><a href="{{ route('login') }}">Back to sign in</a></p>
    </div>
</body>
</html>
