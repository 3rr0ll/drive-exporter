<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Google Drive · {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #0f172a; color: #f1f5f9; font: 1rem/1.5 system-ui, sans-serif; }
        a { color: #a5b4fc; text-underline-offset: .2em; }
        nav { background: #1e293b; border-bottom: 1px solid #334155; }
        nav div, main { max-width: 56rem; margin: auto; padding-inline: 1.25rem; }
        nav div { display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; padding-block: 1rem; }
        main { padding-block: 2rem; }
        h1 { margin: 0; font-size: 1.65rem; }
        h2 { margin: 0 0 .75rem; font-size: 1.1rem; }
        p { margin: .4rem 0 0; }
        .muted { color: #a9b7cb; }
        .panel { margin-top: 1.25rem; padding: 1.25rem; background: #1e293b; border: 1px solid #334155; border-radius: .75rem; }
        label { display: block; margin-bottom: .4rem; font-weight: 600; }
        .field { display: flex; flex-wrap: wrap; gap: .6rem; }
        input, button { padding: .6rem .8rem; border: 1px solid #475569; border-radius: .45rem; font: inherit; }
        input { flex: 1 1 15rem; min-width: 0; background: #0f172a; color: inherit; }
        button { color: #f8fafc; background: #3730a3; border-color: #6366f1; font-weight: 600; cursor: pointer; }
        button:hover { background: #4338ca; }
        button.secondary { background: #263348; border-color: #64748b; }
        button.secondary:hover { background: #334155; }
        :focus-visible { outline: 2px solid #a5b4fc; outline-offset: 3px; }
        .connection { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: .75rem; }
        .connection p { max-width: 38rem; }
        ul { padding: 0; margin: 1.25rem 0 0; list-style: none; }
        li { padding: .8rem 0; border-top: 1px solid #334155; }
        .result { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: .25rem .75rem; }
        .result strong { overflow-wrap: anywhere; }
        .detail { font-size: .9rem; }
        .status { font-size: .85rem; font-weight: 600; color: #fcd34d; }
        .status[data-status="Accessible"], .saved { color: #86efac; }
        .status[data-status="Not checked"] { color: #a9b7cb; }
        .error { color: #fda4af; }
    </style>
</head>
<body>
<nav aria-label="Main navigation">
    <div>
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('settings.env.index') }}">Env Variables</a>
        <span aria-current="page">Google Drive</span>
    </div>
</nav>

<main>
    <h1>Google Drive</h1>

    <section class="panel" aria-label="Root folder settings">
        <form method="POST" action="{{ route('settings.drive.update') }}">
            @csrf
            @method('PUT')
            <label for="folder_id">Root folder ID</label>
            <div class="field">
                <input id="folder_id" name="folder_id" type="text" required maxlength="255" spellcheck="false" autocomplete="off"
                    value="{{ old('folder_id', $folderId) }}" aria-describedby="folder-help{{ $errors->has('folder_id') ? ' folder-error' : '' }}"
                    @error('folder_id') aria-invalid="true" @enderror>
                <button type="submit" class="secondary">Save folder ID</button>
            </div>
            <p id="folder-help" class="muted">Copy the ID after <code>/folders/</code> from the Ahrefs CSV files link and save it before testing.</p>
            @error('folder_id')
                <p id="folder-error" class="error" role="alert">{{ $message }}</p>
            @enderror
            @if (session('drive_saved'))
                <p class="saved" role="status">Folder ID saved.</p>
            @endif
        </form>
    </section>

    <section class="panel" aria-labelledby="connection-heading">
        <div class="connection">
            <div>
                <h2 id="connection-heading">Connection test</h2>
                <p class="muted">Share the root folder with the service account. Set the server-side JSON key path in <a href="{{ route('settings.env.index') }}">Env Variables</a> using <code>GOOGLE_SERVICE_ACCOUNT_JSON</code>.</p>
            </div>
            <form method="POST" action="{{ route('settings.drive.test') }}">
                @csrf
                <button type="submit">Test connection</button>
            </form>
        </div>

        @if ($checks !== null)
            <ul aria-label="Folder check results" role="list">
                @foreach ($checks as $check)
                    <li>
                        <div class="result">
                            <strong>{{ $check['path'] }}</strong>
                            <span class="status" data-status="{{ $check['status'] }}">{{ $check['status'] }}</span>
                        </div>
                        <p class="detail muted">{{ $check['detail'] }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</main>
</body>
</html>
