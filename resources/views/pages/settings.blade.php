@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div
        x-data="settingsPage({
            googleAuthUrl: @js(route('google.auth')),
            initialTab: @js(request('tab', 'env')),
        })"
        class="w-full space-y-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">Settings</h1>
                <p class="mt-0.5 text-xs text-ink-muted">Manage environment variables and your Google Drive connection.</p>
            </div>

            <div class="inline-flex border border-border bg-surface p-0.5 rounded-sm">
                <button
                    type="button"
                    @click="activeTab = 'env'"
                    class="px-3 py-1.5 text-xs font-medium rounded-xs transition-colors cursor-pointer"
                    :class="activeTab === 'env' ? 'bg-[#111214] text-white' : 'text-ink-muted hover:text-ink'"
                >
                    Environment Variables
                </button>
                <button
                    type="button"
                    @click="activeTab = 'google'"
                    class="px-3 py-1.5 text-xs font-medium rounded-xs transition-colors cursor-pointer"
                    :class="activeTab === 'google' ? 'bg-[#111214] text-white' : 'text-ink-muted hover:text-ink'"
                >
                    Google Account
                </button>
            </div>
        </div>

        <x-settings.env-panel />
        <x-settings.google-account-panel />
    </div>
@endsection
