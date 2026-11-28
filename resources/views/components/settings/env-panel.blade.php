<div x-show="activeTab === 'env'" x-cloak class="space-y-4">
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-b border-border bg-surface">
            <div>
                <h2 class="text-sm font-semibold text-ink">Environment Variables</h2>
                <p class="text-xs text-ink-muted">Store configuration keys and secrets used by the application.</p>
            </div>

            <button type="button" @click="openCreate" class="btn-primary-inline py-1.5 px-3 text-xs">
                + Add Variable
            </button>
        </div>

        <form x-show="showForm" x-cloak @submit.prevent="saveVariable" class="p-5 border-b border-border bg-surface-muted space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="env_key" class="input-label">Key</label>
                    <input
                        id="env_key"
                        type="text"
                        x-model="form.key"
                        placeholder="GOOGLE_DRIVE_ROOT_FOLDER_ID"
                        class="input-field font-mono text-xs uppercase"
                        required
                    >
                </div>

                <div>
                    <label for="env_value" class="input-label">
                        Value <span x-show="form.id" class="text-ink-muted font-normal">(leave blank to keep current)</span>
                    </label>
                    <input
                        id="env_value"
                        type="text"
                        x-model="form.value"
                        :required="!form.id"
                        placeholder="Enter value"
                        class="input-field font-mono text-xs"
                    >
                </div>

                <div>
                    <label for="env_type" class="input-label">Type</label>
                    <x-ui.select
                        id="env_type"
                        size="xs"
                        x-model="form.type"
                        :options="[
                            'secret' => 'Secret',
                            'config' => 'Config',
                        ]"
                    />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="cancelForm" class="btn-secondary">Cancel</button>
                <button type="submit" :disabled="saving" class="btn-primary-inline py-1.5 px-4 text-xs">
                    <span x-show="!saving" x-text="form.id ? 'Update' : 'Save'"></span>
                    <span x-show="saving" x-cloak class="inline-flex items-center gap-1.5">
                        <x-ui.spinner class="w-3.5 h-3.5" />
                        <span>Saving</span>
                    </span>
                </button>
            </div>
        </form>

        <p x-show="envError" x-cloak x-text="envError" class="input-error px-5 pt-3"></p>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Key</th>
                        <th>Value</th>
                        <th class="w-28">Type</th>
                        <th class="w-40 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody x-show="envLoading">
                    <x-skeleton.env-table-skeleton />
                </tbody>
                <tbody x-show="!envLoading" x-cloak>
                    <template x-if="variables.length === 0">
                        <tr>
                            <td colspan="4" class="py-10 text-center text-xs text-ink-muted">No environment variables yet.</td>
                        </tr>
                    </template>

                    <template x-for="variable in variables" :key="variable.id">
                        <tr>
                            <td class="font-mono text-xs font-medium text-ink whitespace-nowrap" x-text="variable.key"></td>
                            <td class="font-mono text-xs text-ink-muted">
                                <span x-text="variable.type === 'config' && revealedValues[variable.id] !== undefined ? revealedValues[variable.id] : '••••••••'"></span>
                            </td>
                            <td>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium rounded-sm capitalize"
                                    :class="variable.type === 'secret' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200'"
                                    x-text="variable.type"
                                ></span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        x-show="variable.type === 'config'"
                                        type="button"
                                        @click="toggleReveal(variable)"
                                        class="btn-secondary py-1 px-2 text-[11px]"
                                        x-text="revealedValues[variable.id] !== undefined ? 'Hide' : 'Reveal'"
                                    ></button>
                                    <button
                                        type="button"
                                        @click="openEdit(variable)"
                                        class="btn-secondary py-1 px-2 text-[11px]"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="promptDeleteVariable(variable)"
                                        class="btn-secondary py-1 px-2 text-[11px] text-red-600 hover:border-red-400"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <x-global.confirm-modal
        open="deleteTarget !== null"
        title="Delete environment variable"
        message="deleteTarget ? `Are you sure you want to delete ${deleteTarget.key}? This action cannot be undone.` : ''"
        confirm-text="Delete"
        loading="deleting"
        on-confirm="confirmDeleteVariable()"
        on-cancel="cancelDeleteVariable()"
    />
</div>
