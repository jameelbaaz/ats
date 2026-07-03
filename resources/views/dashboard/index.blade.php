<x-layout>
    <section class="flex flex-col gap-4">
        @can('pipeline.view')
        <div class="bg-white p-4 rounded-lg shadow-md">
            <div class="flex flex-wrap gap-2">
                @role('Senior Recruiter')
                <a href="{{ route('dashboard.recruitment') }}" class="inline-block bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded">
                    Open Recruitment Dashboard
                </a>
                @endrole
                <a href="{{ route('applicants.activity.livewire') }}" class="inline-block bg-indigo-500 hover:bg-indigo-600 text-white px-4 py-2 rounded">
                    Open Hiring Activity
                </a>
                <a href="{{ route('applicants.pipeline.livewire') }}" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                    Open Pipeline
                </a>
            </div>
        </div>
        @endcan

        <div class="bg-white p-8 rounded-lg shadow-md w-full">
            <h3 class="text-3xl text-center font-bold mb-4">
                Profile info
            </h3>

            @if ($user->avatar)
                <div class="mt-2 flex justify-center">
                  <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                  style="width:120px;height:auto" class="object-cover rounded-full">
                </div>
            @endif

            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <x-inputs.text id="name" name="name" label="Name" value="{{ auth()->user()->name }}" />
                <x-inputs.text id="email" type="email" name="email" label="Email" value="{{ auth()->user()->email }}" />
                <x-inputs.text id="phone" name="phone" label="Phone" value="{{ auth()->user()->phone }}" />
                <x-inputs.file id="avatar" name="avatar" label="Upload Avatar" />

                <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded focus:outline-none">
                    Update Profile
                </button>
            </form>
        </div>
        <div id="change-password" class="bg-white p-8 rounded-lg shadow-md w-full">
            <h3 class="text-3xl text-center font-bold mb-4">Change Password</h3>

            @if(session('success_password'))
                <div class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                    {{ session('success_password') }}
                </div>
            @endif

            <form action="{{ route('profile.password') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="block text-gray-700" for="current_password">Current Password</label>
                    <input id="current_password" type="password" name="current_password"
                        class="w-full px-4 py-2 border rounded focus:outline-none @error('current_password') border-red-500 @enderror"
                        autocomplete="current-password">
                    @error('current_password')
                        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700" for="new_password">New Password</label>
                    <input id="new_password" type="password" name="new_password"
                        class="w-full px-4 py-2 border rounded focus:outline-none @error('new_password') border-red-500 @enderror"
                        autocomplete="new-password">
                    @error('new_password')
                        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700" for="new_password_confirmation">Confirm New Password</label>
                    <input id="new_password_confirmation" type="password" name="new_password_confirmation"
                        class="w-full px-4 py-2 border rounded focus:outline-none"
                        autocomplete="new-password">
                </div>

                <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded focus:outline-none">
                    Change Password
                </button>
            </form>
        </div>
    </section>

    <x-bottom-banner />
</x-layout>
