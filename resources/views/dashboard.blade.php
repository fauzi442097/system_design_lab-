<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="data:,">
    <title>Dashboard — Laravel Distributed Session Lab</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            margin: 0;
            padding: 2rem;
            line-height: 1.5;
        }
        .container {
            max-width: 820px;
            margin: 0 auto;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        h1 { margin: 0; font-size: 1.5rem; }
        h2 { margin-top: 0; font-size: 1.15rem; }
        .badge-auth {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }
        .stat {
            background: #f1f5f9;
            padding: 0.85rem 1rem;
            border-radius: 8px;
        }
        .stat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.04em;
        }
        .stat-value {
            font-size: 0.98rem;
            font-weight: 600;
            margin-top: 0.25rem;
            word-break: break-all;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .badge-ok { color: #15803d; }
        button {
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.55rem 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }
        button.secondary { background: #475569; }
        button.danger { background: #dc2626; }
        pre {
            background: #0f172a;
            color: #e2e8f0;
            padding: 1rem;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 0.85rem;
            margin-bottom: 0;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <div>
            <h1>Authenticated Dashboard</h1>
            <span class="badge-auth">Authenticated Session Active</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="danger">Logout</button>
        </form>
    </div>

    <div class="card">
        <h2>Server &amp; Token Information</h2>
        <div class="grid">
            <div class="stat">
                <div class="stat-label">Current Server Instance</div>
                <div class="stat-value badge-ok">{{ $serverId }}</div>
            </div>
            <div class="stat">
                <div class="stat-label">Application Status</div>
                <div class="stat-value badge-ok">Running</div>
            </div>
            <div class="stat">
                <div class="stat-label">Session Driver</div>
                <div class="stat-value">{{ $sessionDriver }}</div>
            </div>
            <div class="stat">
                <div class="stat-label">Authenticated User</div>
                <div class="stat-value">{{ $userName }} ({{ $userEmail }})</div>
            </div>
            <div class="stat">
                <div class="stat-label">Session Token (Masked ID)</div>
                <div class="stat-value">{{ $maskedSessionId ?? '—' }}</div>
            </div>
            <div class="stat">
                <div class="stat-label">CSRF Token (Masked)</div>
                <div class="stat-value">{{ $maskedCsrfToken ?? '—' }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Debug Information</h2>
        <div class="actions">
            <button type="button" onclick="fetchDebug('/debug')">Refresh Debug Info (/debug)</button>
            <button type="button" class="secondary" onclick="fetchDebug('/debug/app-a')">Test App A (/debug/app-a)</button>
            <button type="button" class="secondary" onclick="fetchDebug('/debug/app-b')">Test App B (/debug/app-b)</button>
            <button type="button" class="secondary" onclick="fetchDebug('/services')">Check Services (/services)</button>
        </div>
        <pre id="debug-output">Click a button above to inspect live JSON response...</pre>
    </div>
</div>

<script>
    async function fetchDebug(endpoint) {
        const output = document.getElementById('debug-output');
        output.textContent = 'Loading ' + endpoint + '...';
        try {
            const response = await fetch(endpoint, { credentials: 'same-origin' });
            const data = await response.json();
            output.textContent = JSON.stringify(data, null, 2);
        } catch (err) {
            output.textContent = 'Request failed: ' + err.message;
        }
    }
</script>
</body>
</html>
