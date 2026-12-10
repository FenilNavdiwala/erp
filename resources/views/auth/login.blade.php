<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Login — Kranti Engineers ERP</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('css/erp-custom.css') }}">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 15% 20%, #1e293b 0%, #0f172a 100%);
            padding: 20px;
        }

        .login-card {
            background: #ffffff;
            border-radius: var(--radius-xl);
            width: 100%;
            max-width: 440px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            padding: 36px 36px 20px;
            text-align: center;
        }

        .login-logo {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: contain;
            margin: 0 auto 16px;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            border: 3px solid #eff6ff;
        }

        .login-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
        }

        .login-subtitle {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .login-body {
            padding: 10px 36px 36px;
        }

        .input-icon-group {
            position: relative;
        }

        .input-icon-group i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .input-icon-group input {
            padding-left: 40px;
        }

        .captcha-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .captcha-frame {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 60px;
            border: 1px solid var(--surface-border);
            border-radius: var(--radius-md);
            background: #f8fafc;
            overflow: hidden;
            flex: 1;
        }

        .captcha-frame img {
            display: block;
            height: 60px;
            width: auto;
        }

        .captcha-refresh {
            width: 42px;
            height: 42px;
            border: 1px solid var(--surface-border);
            border-radius: var(--radius-md);
            background: #fff;
            color: var(--primary);
            cursor: pointer;
            flex-shrink: 0;
        }

        .captcha-refresh:hover {
            background: #eff6ff;
        }

        .demo-credentials-box {
            background: #f8fafc;
            border: 1px solid var(--surface-border);
            border-radius: var(--radius-md);
            padding: 12px;
            margin-top: 20px;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }
            .login-header {
                padding: 24px 20px 16px;
            }
            .login-body {
                padding: 8px 20px 24px;
            }
            .captcha-row {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <img src="{{ asset('logo.jpeg') }}" alt="Kranti Engineers Logo" class="login-logo">
            <h1 class="login-title">KRANTI ENGINEERS</h1>
            <p class="login-subtitle">Workshop Inventory & Motor Repair ERP</p>
        </div>

        <div class="login-body">
            @if($errors->any())
                <div style="background: #fef2f2; border: 1px solid #fee2e2; border-radius: 8px; padding: 12px; margin-bottom: 20px; color: #991b1b; font-size: 0.85rem;">
                    <i class="fa-solid fa-circle-exclamation" style="margin-right: 6px;"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label class="form-label required" for="email">Work Email</label>
                    <div class="input-icon-group">
                        <i class="fa-regular fa-envelope"></i>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control-erp @error('email') is-invalid @enderror" 
                            placeholder="admin@krantierp.com" 
                            value="{{ old('email', 'admin@krantierp.com') }}" 
                            required 
                            autofocus 
                        />
                    </div>
                </div>

                <div class="form-group" style="margin-top: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label class="form-label required" for="password" style="margin-bottom: 0;">Password</label>
                    </div>
                    <div class="input-icon-group">
                        <i class="fa-solid fa-lock"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control-erp @error('password') is-invalid @enderror" 
                            placeholder="••••••••" 
                            value="admin123"
                            required 
                        />
                    </div>
                </div>

                <div class="form-group" style="margin-top: 18px;">
                    <label class="form-label required" for="captcha">Security code</label>
                    <div class="captcha-row">
                        <div class="captcha-frame">
                            <img
                                id="login-captcha"
                                src="{{ route('login.captcha') }}?v={{ uniqid() }}"
                                alt="Security code"
                                width="176"
                                height="60"
                            >
                        </div>
                        <button type="button" class="captcha-refresh" id="captcha-refresh" aria-label="Refresh security code" title="Refresh security code">
                            <i class="fa-solid fa-rotate-right"></i>
                        </button>
                    </div>
                    <input
                        type="text"
                        id="captcha"
                        name="captcha"
                        class="form-control-erp @error('captcha') is-invalid @enderror"
                        placeholder="Enter the code shown above"
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        maxlength="5"
                        required
                        style="margin-top: 10px; letter-spacing: 0.18em; text-transform: uppercase;"
                    />
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin: 18px 0 24px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: var(--text-secondary); cursor: pointer;">
                        <input type="checkbox" name="remember" style="accent-color: var(--primary);" checked> Remember this device
                    </label>
                    <a href="{{ route('password.request') }}" style="font-size: 0.85rem;">Forgot password</a>
                </div>

                <button type="submit" class="btn-erp btn-erp-primary" style="width: 100%; padding: 12px; font-size: 0.95rem;">
                    Sign in to ERP <i class="fa-solid fa-arrow-right" style="margin-left: 6px;"></i>
                </button>
            </form>
        </div>
    </div>
    <script>
        document.getElementById('captcha-refresh').addEventListener('click', function () {
            var image = document.getElementById('login-captcha');
            image.src = @json(route('login.captcha')) + '?v=' + Date.now();
        });
    </script>
</body>
</html>
