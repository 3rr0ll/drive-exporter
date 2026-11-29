<div x-show="activeTab === 'google'" x-cloak>
    <div class="card">
        <div class="px-5 py-3 border-b border-border bg-surface">
            <h2 class="text-sm font-semibold text-ink">Google Account</h2>
            <p class="text-xs text-ink-muted">Connect your Google Drive account to sync and export domain CSV files.</p>
        </div>

        <div x-show="googleLoading">
            <x-skeleton.google-account-skeleton />
        </div>

        <div x-show="!googleLoading" x-cloak class="p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-ink">Google Drive API</span>
                    <template x-if="googleConnected">
                        <span class="badge-category">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>Connected</span>
                        </span>
                    </template>
                    <template x-if="!googleConnected">
                        <span class="badge-category">
                            <span class="w-1.5 h-1.5 rounded-full bg-neutral-400 shrink-0"></span>
                            <span>Not connected</span>
                        </span>
                    </template>
                </div>

                <template x-if="googleConnected && googleAccount">
                    <div class="flex items-center gap-2.5 pt-1">
                        <template x-if="googleAccount.photo">
                            <img :src="googleAccount.photo" :alt="googleAccount.name || 'Google account'" referrerpolicy="no-referrer" class="w-7 h-7 rounded-full border border-border">
                        </template>
                        <div>
                            <p class="text-xs font-medium text-ink" x-text="googleAccount.name || 'Google Account'"></p>
                            <p class="text-xs text-ink-muted" x-text="googleAccount.email"></p>
                        </div>
                    </div>
                </template>

                <template x-if="!googleConnected || !googleAccount">
                    <p class="text-xs text-ink-muted">
                        Required for searching Drive folders and streaming ZIP exports.
                    </p>
                </template>
            </div>

            <div class="flex items-center gap-2">
                <template x-if="googleConnected">
                    <button
                        type="button"
                        @click="promptDisconnectGoogle"
                        class="btn-secondary text-red-600 hover:border-red-400"
                    >
                        Disconnect
                    </button>
                </template>

                <template x-if="!googleConnected">
                    <a :href="googleAuthUrl" class="btn-primary-inline py-1.5 px-4 text-xs no-underline">
                        Connect Google Account
                    </a>
                </template>
            </div>
        </div>

        <p x-show="googleError" x-cloak x-text="googleError" class="input-error px-5 pb-4"></p>
    </div>

    <x-global.confirm-modal
        open="showDisconnectModal"
        title="Disconnect Google account"
        message="'Are you sure you want to disconnect Google Drive? You will need to reconnect to search or export files.'"
        confirm-text="Disconnect"
        loading-text="Disconnecting"
        loading="disconnectingGoogle"
        on-confirm="confirmDisconnectGoogle()"
        on-cancel="cancelDisconnectGoogle()"
    />
</div>
