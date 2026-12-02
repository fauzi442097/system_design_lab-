<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="data:,">
    <title>Login — Laravel Distributed Session Lab</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            box-sizing: border-box;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }
        .server-pill {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.35rem 0;
            font-size: 1.4rem;
        }
        .subtitle {
            margin: 0 0 1.5rem 0;
            color: #64748b;
            font-size: 0.9rem;
        }
        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }
        input[type="email"], input[type="password"] {
            width: 100%;
            box-sizing: border-box;
            padding: 0.6rem 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        button {
            width: 100%;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.65rem 1rem;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover {
            background: #1d4ed8;
        }
        .error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 0.65rem 0.9rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        .hint {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
            font-size: 0.82rem;
            color: #64748b;
        }
        code {
            background: #f1f5f9;
            padding: 0.1rem 0.35rem;
            border-radius: 4px;
            color: #0f172a;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="server-pill">Server: {{ $serverId }} | Driver: {{ $sessionDriver }}</div>
    <h1>Sign In</h1>
    <p class="subtitle">Laravel Distributed Session Lab — Authentication</p>

    @if ($authenticatedOnThisServer)
        <div class="hint" style="margin-top: 0; margin-bottom: 1rem; padding: 0.75rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46;">
            You are already authenticated on <strong>{{ $serverId }}</strong> as <strong>{{ $userEmail }}</strong>.
            <div style="margin-top: 0.4rem;">
                <a href="{{ route('dashboard') }}" style="color: #047857; font-weight: 600;">Go to Dashboard &rarr;</a>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', 'admin@example.com') }}" required autofocus>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" value="password123" required>

        <button type="submit">Login</button>
    </form>

    <div class="hint">
        Demo account: <code>admin@example.com</code> / <code>password123</code><br>
        Deterministic App A login: <code>http://localhost/app-a/login</code>
    </div>
</div>
</body>
</html>
