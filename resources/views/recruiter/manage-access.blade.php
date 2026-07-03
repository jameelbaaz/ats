<x-recruiter-layout title="Access & Roles">

    @php
        $activeTab = session('_tab', 'access');
        // Keep roles tab active after role update
        if (session('success') && request()->routeIs('roles.update')) {
            $activeTab = 'roles';
        }

        $userOptions = $users->map(function ($user) {
            return [
                'id'           => (string) $user->id,
                'label'        => "{$user->name} ({$user->email})",
                'current_role' => $user->getRoleNames()->first() ?? '',
            ];
        })->values();

        $defaultUser   = $userOptions->first();
        $defaultUserId = old('user_id', $defaultUser['id'] ?? '');
        $defaultRole   = old('role', $defaultUser['current_role'] ?? ($roles->first() ?? ''));
        $rolesArray    = $roles->values()->all();

        $jobsForAlpine = $jobs->map(fn($j) => ['id' => $j->id, 'title' => $j->title, 'user_id' => $j->user_id])->values()->all();
    @endphp

    {{-- Tab bar --}}
    <div x-data="{ tab: '{{ old('_tab', $activeTab) }}' }" class="space-y-6">

        <div class="flex gap-1 border-b border-gray-200">
            <button @click="tab = 'access'"
                    :class="tab === 'access' ? 'border-b-2 border-blue-600 text-blue-700 font-semibold' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2.5 text-sm transition-colors -mb-px">
                <i class="fa fa-key mr-1.5"></i>Job Access
            </button>
            <button @click="tab = 'roles'"
                    :class="tab === 'roles' ? 'border-b-2 border-blue-600 text-blue-700 font-semibold' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2.5 text-sm transition-colors -mb-px">
                <i class="fa fa-shield-halved mr-1.5"></i>User Roles
            </button>
        </div>

        {{-- Flash messages --}}
        @if(session('success'))
            <div class="rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif
        @if(session('info'))
            <div class="rounded-md bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">
                {{ session('info') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- ── Tab: Job Access ────────────────────────────────────────────── --}}
        <div x-show="tab === 'access'" x-cloak>

            <div class="max-w-3xl space-y-6">

                <div>
                    <h1 class="text-lg font-bold text-gray-800">Manage Job Access</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Grant a Recruiter visibility into another Recruiter's job posts.</p>
                </div>

                {{-- Grant form --}}
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5"
                     x-data="{
                        ownerId: '{{ old('owner_id', '') }}',
                        jobId: '{{ old('job_id', '') }}',
                        allJobs: @js($jobsForAlpine),
                        filteredJobs() {
                            if (!this.ownerId) return [];
                            return this.allJobs.filter(j => String(j.user_id) === String(this.ownerId));
                        }
                     }">

                    <h2 class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-4">Grant New Access</h2>

                    <form method="POST" action="{{ route('recruiter.access.store') }}" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Owner Recruiter</label>
                                <select name="owner_id" x-model="ownerId" @change="jobId = ''" required
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('owner_id') border-red-400 @enderror">
                                    <option value="">— Select —</option>
                                    @foreach($recruiters as $r)
                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                    @endforeach
                                </select>
                                @error('owner_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">
                                    Specific Job
                                    <span class="font-normal text-gray-400">(optional — blank = all jobs)</span>
                                </label>
                                <select name="job_id" x-model="jobId"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        :disabled="!ownerId">
                                    <option value="">All jobs from owner</option>
                                    <template x-for="job in filteredJobs()" :key="job.id">
                                        <option :value="job.id" :selected="jobId == job.id" x-text="job.title"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Delegate Recruiter</label>
                                <select name="delegate_id" required
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('delegate_id') border-red-400 @enderror">
                                    <option value="">— Select —</option>
                                    @foreach($recruiters as $r)
                                        <option value="{{ $r->id }}" {{ old('delegate_id') == $r->id ? 'selected' : '' }}>
                                            {{ $r->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('delegate_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>

                        </div>

                        <div>
                            <button type="submit"
                                    class="inline-flex items-center gap-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-4 py-2 rounded-md transition-colors">
                                <i class="fa fa-plus"></i>
                                Grant Access
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Rules table --}}
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h2 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Current Access Rules</h2>
                    </div>

                    @if($delegates->isEmpty())
                        <div class="px-5 py-8 text-center text-sm text-gray-400">
                            No access rules configured yet.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wide">
                                    <tr>
                                        <th class="px-5 py-3 text-left">Owner</th>
                                        <th class="px-5 py-3 text-left">Job</th>
                                        <th class="px-5 py-3 text-left">Delegate (gets access)</th>
                                        <th class="px-5 py-3 text-left hidden sm:table-cell">Granted by</th>
                                        <th class="px-5 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($delegates as $entry)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-5 py-3 font-medium text-gray-800">{{ $entry->owner->name }}</td>
                                            <td class="px-5 py-3 text-gray-600">
                                                @if($entry->job)
                                                    <span class="inline-flex items-center gap-1 text-xs bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-full px-2 py-0.5">
                                                        <i class="fa fa-briefcase"></i>
                                                        {{ $entry->job->title }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-gray-400 italic">All jobs</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3 text-gray-700">{{ $entry->delegate->name }}</td>
                                            <td class="px-5 py-3 text-gray-500 hidden sm:table-cell">{{ $entry->grantedBy->name }}</td>
                                            <td class="px-5 py-3 text-right">
                                                <form method="POST" action="{{ route('recruiter.access.destroy', $entry) }}"
                                                      onsubmit="return confirm('Revoke this access rule?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1 text-xs text-red-600 hover:text-red-800 font-medium">
                                                        <i class="fa fa-ban"></i> Revoke
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

            </div>
        </div>

        {{-- ── Tab: User Roles ────────────────────────────────────────────── --}}
        <div x-show="tab === 'roles'" x-cloak>

            <div class="max-w-xl space-y-4">

                <div>
                    <h1 class="text-lg font-bold text-gray-800">Manage User Roles</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Change any user's role in the system.</p>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5"
                    x-data="{
                        selectedUser: @js($defaultUserId),
                        selectedRole: @js($defaultRole),
                        users: @js($userOptions),
                        roles: @js($rolesArray),
                        updateUrlTemplate: @js(route('roles.update', ['user' => '__USER__'])),
                        syncRoleFromUser() {
                            const selected = this.users.find(u => u.id === this.selectedUser);
                            if (!selected) return;
                            const cur = selected.current_role;
                            if (cur && this.roles.includes(cur)) { this.selectedRole = cur; return; }
                            if (!this.roles.includes(this.selectedRole)) this.selectedRole = this.roles[0] ?? '';
                        },
                        currentRoleLabel() {
                            const selected = this.users.find(u => u.id === this.selectedUser);
                            return selected && selected.current_role ? selected.current_role : 'No role assigned';
                        },
                        selectedUserLabel() {
                            const selected = this.users.find(u => u.id === this.selectedUser);
                            return selected ? selected.label : 'this user';
                        },
                        confirmUpdate(event) {
                            if (!window.confirm(`Change role for ${this.selectedUserLabel()} to ${this.selectedRole}?`)) {
                                event.preventDefault();
                            }
                        }
                    }"
                    x-init="syncRoleFromUser()"
                >
                    @if($userOptions->isEmpty())
                        <p class="text-gray-500 text-sm">No users found.</p>
                    @else
                        <form method="POST" class="space-y-4"
                              x-bind:action="updateUrlTemplate.replace('__USER__', selectedUser)"
                              x-on:submit="confirmUpdate($event)">
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Select User</label>
                                <select name="user_id" x-model="selectedUser" @change="syncRoleFromUser()" required
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @foreach($userOptions as $opt)
                                        <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Select Role</label>
                                <select name="role" x-model="selectedRole" required
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('role') border-red-400 @enderror">
                                    @foreach($roles as $role)
                                        <option value="{{ $role }}">{{ $role }}</option>
                                    @endforeach
                                </select>
                                @error('role')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>

                            <div class="text-sm text-gray-500">
                                Current role:
                                <span class="font-semibold text-gray-700" x-text="currentRoleLabel()"></span>
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-4 py-2 rounded-md transition-colors">
                                <i class="fa fa-check"></i>
                                Update Role
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

    </div>

</x-recruiter-layout>
