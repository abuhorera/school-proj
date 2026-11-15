<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Not allowed</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; }
        .card { max-width: 440px; margin: 16px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px;
                padding: 32px 28px; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); text-align: center; }
        .code { font-size: 12px; font-weight: 700; letter-spacing: .08em; color: #b91c1c; }
        h1 { font-size: 20px; margin: 8px 0 10px; }
        p { font-size: 14px; line-height: 1.55; color: #475569; margin: 0 0 22px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        a { display: inline-block; padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; }
        .primary { background: #0f172a; color: #fff; }
        .ghost { border: 1px solid #cbd5e1; color: #0f172a; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">403 · NOT ALLOWED</div>
        <h1>You don't have access to this page</h1>
        <p>{{ $exception->getMessage() ?: 'Your role does not allow this. Ask a school admin if you need access.' }}</p>
        <div class="actions">
            @auth
                <a class="primary" href="{{ route('dashboard') }}">Go to dashboard</a>
            @endauth
            <a class="ghost" href="javascript:history.back()">Go back</a>
        </div>
    </div>
</body>
</html>
