<div x-data="{ pageName: 'Role Management', isHome: false }">
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Roles
                    </h3>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    @if (auth()->user()->can('auth.roles.create'))
                        <div>
                            <a
                                class="btn primary w-full justify-center sm:w-auto"
                                href="{{ backend_route('auth.roles.create') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-plus"></span>
                                Create Role
                            </a>
                        </div>
                    @endif
                    <div class="input-group w-full sm:w-auto">
                        <input
                            class="form-input w-full p-2"
                            id="q"
                            name="q"
                            type="text"
                            placeholder="Search roles..."
                            wire:model.live.debounce="search"
                        >
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-100 dark:border-gray-800">
                <div class="max-w-full overflow-x-auto">
                    <table
                        class="datatable min-w-full"
                        width="100%"
                        cellspacing="0"
                    >
                        <thead>
                            <tr>
                                <th>
                                    <p>Role Name</p>
                                </th>
                                <th>
                                    <p>Slug</p>
                                </th>
                                <th>
                                    <p>Level</p>
                                </th>
                                <th>
                                    <p>Users</p>
                                </th>
                                <th>
                                    <p>Description</p>
                                </th>
                                <th>
                                    <p>Actions</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($roles as $role)
                                <tr wire:key="role-{{ $role->id }}">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if ($role->level === 0)
                                                <span class="fa-solid fa-crown text-warning"></span>
                                            @else
                                                <span class="fa-solid fa-shield-halved text-primary"></span>
                                            @endif
                                            <p class="font-medium">{{ $role->name }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="font-mono text-sm">{{ $role->slug }}</p>
                                    </td>
                                    <td>
                                        <span
                                            class="@if ($role->level === 0) bg-warning/10 text-warning
                                            @elseif ($role->level <= 5) bg-success/10 text-success
                                            @else bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                        >
                                            Level {{ $role->level }}
                                        </span>
                                    </td>
                                    <td>
                                        <p>{{ $role->users_count }}</p>
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $role->description ? Str::limit($role->description, 50) : '-' }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->can('auth.roles.update') && $roleFlags[$role->id]['canEdit'])
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('auth.roles.edit', ['role' => $role->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="fa-solid fa-pen-to-square"></span>
                                                    <span class="tooltip">Edit</span>
                                                </a>
                                            @endif
                                            @if (auth()->user()->can('auth.roles.delete') && $roleFlags[$role->id]['canDelete'])
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    type="button"
                                                    x-data="authRoleDeleteConfirm('Are you sure you want to delete the role &quot;{{ $role->name }}&quot;? {{ $role->users_count > 0 ? 'This role is assigned to ' . $role->users_count . ' user(s).' : '' }}')"
                                                    @click="handleClick()"
                                                    wire:click="confirmDelete('{{ $role->delete_token }}')"
                                                >
                                                    <span class="fa-solid fa-trash-can"></span>
                                                    <span class="tooltip">Delete</span>
                                                </button>
                                            @endif
                                            @if (auth()->user()->can('auth.permissions.read') && $roleFlags[$role->id]['canEditPermissions'])
                                                <a
                                                    class="btn-icon primary has-tooltip group"
                                                    href="{{ backend_route('auth.roles.permissions', ['role' => $role->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="fa-solid fa-key"></span>
                                                    <span class="tooltip">Permissions</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="6"
                                    >
                                        @if ($search)
                                            No roles found matching "{{ $search }}".
                                        @else
                                            No roles found. Create your first role to get started.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="{{ csp_nonce() }}">
    (() => {
        const register = () => {
        Alpine.data('authRoleDeleteConfirm', (message) => ({
            handleClick() {
                this.$dispatch('confirm-dialog', {
                    title: 'Delete Role',
                    message,
                    confirmText: 'Yes, Delete',
                    cancelText: 'Cancel',
                    confirmColor: 'danger',
                    icon: 'fa-solid fa-trash',
                    onConfirm: () => {
                        this.$wire.deleteRole();
                    }
                });
            }
        }));
        };
    document.addEventListener('alpine:init', register);
    if (window.Alpine) {
        register();
    }
    })();
</script>
