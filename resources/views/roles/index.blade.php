<x-recruiter-layout>
    @php
        $userOptions = $users->map(function ($user) {
            return [
                'id' => (string) $user->id,
                'label' => "{$user->name} ({$user->email})",
                'current_role' => $user->getRoleNames()->first() ?? '',
            ];
        })->values();

        $defaultUser = $userOptions->first();
        $defaultUserId = old('user_id', $defaultUser['id'] ?? '');
        $defaultRole = old('role', $defaultUser['current_role'] ?? ($roles->first() ?? ''));
        $rolesArray = $roles->values()->all();
    @endphp

    <section class="max-w-3xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-6"
            x-data="{
                selectedUser: @js($defaultUserId),
                selectedRole: @js($defaultRole),
                users: @js($userOptions),
                roles: @js($rolesArray),
                updateUrlTemplate: @js(route('roles.update', ['user' => '__USER__'])),
                syncRoleFromUser() {
                    const selected = this.users.find((user) => user.id === this.selectedUser);
                    if (!selected) {
                        return;
                    }

                    const currentRole = selected.current_role;

                    if (currentRole && this.roles.includes(currentRole)) {
                        this.selectedRole = currentRole;
                        return;
                    }

                    if (!this.roles.includes(this.selectedRole)) {
                        this.selectedRole = this.roles[0] ?? '';
                    }
                },
                currentRoleLabel() {
                    const selected = this.users.find((user) => user.id === this.selectedUser);
                    return selected && selected.current_role ? selected.current_role : 'No role assigned';
                },
                selectedUserLabel() {
                    const selected = this.users.find((user) => user.id === this.selectedUser);
                    return selected ? selected.label : 'this user';
                },
                confirmUpdate(event) {
                    const message = `Change role for ${this.selectedUserLabel()} to ${this.selectedRole}?`;
                    if (!window.confirm(message)) {
                        event.preventDefault();
                    }
                }
            }"
            x-init="syncRoleFromUser()"
        >
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-semibold">Manage User Roles</h2>
                <span class="text-sm text-gray-500">Recruiter access only</span>
            </div>

            @if ($userOptions->isEmpty())
                <p class="text-gray-600">No users found.</p>
            @else
                <form method="POST"
                    class="space-y-4"
                    x-bind:action="updateUrlTemplate.replace('__USER__', selectedUser)"
                    x-on:submit="confirmUpdate($event)"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700 mb-1">Select User</label>
                        <select
                            id="user_id"
                            name="user_id"
                            x-model="selectedUser"
                            x-on:change="syncRoleFromUser()"
                            class="w-full rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            required
                        >
                            @foreach ($userOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Select Role</label>
                        <select
                            id="role"
                            name="role"
                            x-model="selectedRole"
                            class="w-full rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500 @error('role') border-red-500 @enderror"
                            required
                        >
                            @foreach ($roles as $role)
                                <option value="{{ $role }}">{{ $role }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="text-sm text-gray-600">
                        Current role for selected user:
                        <span class="font-semibold" x-text="currentRoleLabel()"></span>
                    </div>

                    <button
                        type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                    >
                        Update Role
                    </button>
                </form>
            @endif
        </div>
    </section>
</x-recruiter-layout>
