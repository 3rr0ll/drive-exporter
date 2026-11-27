<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Key Login — {{ config('app.name', 'Laravel') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                font-family: ui-sans-serif, system-ui, sans-serif;
                background: #0f172a;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #e2e8f0;
            }
            .card {
                background: #1e293b;
                border: 1px solid #334155;
                border-radius: 1rem;
                padding: 2.5rem 2rem;
                width: 100%;
                max-width: 420px;
                box-shadow: 0 25px 50px -12px rgba(0,0,0,.5);
            }
            .logo {
                text-align: center;
                margin-bottom: 1.75rem;
            }
            .logo svg { width: 48px; height: 48px; }
            h1 {
                font-size: 1.5rem;
                font-weight: 700;
                text-align: center;
                margin-bottom: .4rem;
                color: #f1f5f9;
            }
            .subtitle {
                text-align: center;
                font-size: .875rem;
                color: #94a3b8;
                margin-bottom: 1.75rem;
            }
            label {
                display: block;
                font-size: .875rem;
                font-weight: 500;
                color: #cbd5e1;
                margin-bottom: .5rem;
            }
            .input-wrap { position: relative; }
            input[type="password"],
            input[type="text"] {
                width: 100%;
                padding: .75rem 2.75rem .75rem 1rem;
                border-radius: .5rem;
                border: 1px solid #334155;
                background: #0f172a;
                color: #f1f5f9;
                font-size: 1rem;
                outline: none;
                transition: border-color .15s;
            }
            input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.25); }
            .toggle-eye {
                position: absolute;
                right: .75rem;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                cursor: pointer;
                color: #64748b;
                padding: 0;
                display: flex;
            }
            .toggle-eye:hover { color: #94a3b8; }
            .error-msg {
                margin-top: .5rem;
                font-size: .8rem;
                color: #f87171;
            }
            button[type="submit"] {
                margin-top: 1.5rem;
                width: 100%;
                padding: .75rem;
                background: #6366f1;
                color: #fff;
                font-weight: 600;
                font-size: 1rem;
                border: none;
                border-radius: .5rem;
                cursor: pointer;
                transition: background .15s, transform .1s;
            }
            button[type="submit"]:hover { background: #4f46e5; }
            button[type="submit"]:active { transform: scale(.98); }
            .footer {
                margin-top: 1.5rem;
                text-align: center;
                font-size: .75rem;
                color: #475569;
            }
        </style>
    @endif
</head>
<body>
    <div class="card">
        <div class="logo">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                 stroke="#6366f1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="15" r="4"/>
                <path d="M19 7h-5m0 0 2-2m-2 2 2 2M12 7l3 4"/>
            </svg>
        </div>

        <h1>{{ config('app.name', 'App') }}</h1>
        <p class="subtitle">Enter your access key to continue</p>

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <div>
                <label for="access_key">Access Key</label>
                <div class="input-wrap">
                    <input
                        id="access_key"
                        name="access_key"
                        type="password"
                        placeholder="••••••••••••••••"
                        autocomplete="current-password"
                        autofocus
                    >
                    <button type="button" class="toggle-eye" onclick="toggleVisibility()" title="Toggle visibility">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                @error('access_key')
                    <p class="error-msg">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit">Unlock &rarr;</button>
        </form>

        <p class="footer">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>

    <script>
        function toggleVisibility() {
            const input = document.getElementById('access_key');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
