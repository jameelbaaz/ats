<!-- Header -->
@props(['fullWidth' => false])
<header class="bg-blue-900 text-white p-4" x-data="{ open: false, processMobileOpen: false }">
    <div class="{{ $fullWidth ? 'w-full px-4' : 'container mx-auto' }} flex justify-between items-center">
        <h1 class="text-3xl font-semibold">
            <a href="{{ url('/') }}">WorkForce</a>
        </h1>
        <nav class="hidden md:flex items-center space-x-4"> 

        <x-nav-link url="/" :active="request()->is('/')" >Home</x-nav-link>
        <x-nav-link url="/jobs" :active="request()->is('jobs')" >All Jobs</x-nav-link>

        @auth
        @php
            $isSeniorRecruiter = auth()->user()?->hasRole('Senior Recruiter');
            $isRecruiter = auth()->user()?->hasRole('Recruiter');
            $canViewPipeline = auth()->user()?->can('pipeline.view');
            $showRecruiterProcessLinks = $canViewPipeline || $isRecruiter || $isSeniorRecruiter;
            $showProcessMenu = $showRecruiterProcessLinks || $isSeniorRecruiter;
            $showMyApplications = auth()->user()?->can('applications.view') && ! $isRecruiter && ! $isSeniorRecruiter;
        @endphp
        @if(! $isSeniorRecruiter && ! $isRecruiter)
        <x-nav-link url="{{ route('bookmarks') }}" :active="request()->is('jobs/saved')" >Saved Jobs</x-nav-link>
        @endif
        @if($showMyApplications)
        <x-nav-link url="{{ route('applicants.my-applications') }}" :active="request()->is('my-applications')" >My Applications</x-nav-link>
        @endif

        @if($isSeniorRecruiter || $isRecruiter)
        <x-nav-link url="{{ route('dashboard.recruiter') }}" :active="request()->is('dashboard/recruiter')" >Dashboard</x-nav-link>
        @endif

        @if($showProcessMenu && ! $isSeniorRecruiter && ! $isRecruiter)
        <div
            class="relative"
            x-data="{ processOpen: false }"
            @keydown.escape.window="processOpen = false"
            @click.away="processOpen = false"
        >
            <button
                type="button"
                class="inline-flex items-center gap-1 py-2 text-white hover:underline"
                @click="processOpen = !processOpen"
                :aria-expanded="processOpen.toString()"
            >
                Process
                <i class="fa fa-chevron-down text-xs"></i>
            </button>

            <div
                x-cloak
                x-show="processOpen"
                class="absolute right-0 z-40 mt-2 w-52 rounded-md border border-blue-700 bg-blue-800 py-1 shadow-lg"
            >
                @if($showRecruiterProcessLinks)
                <a href="{{ route('applicants.activity.livewire') }}" class="block px-4 py-2 text-sm text-white hover:bg-blue-700">Activity</a>
                <a href="{{ route('applicants.pipeline.livewire') }}" class="block px-4 py-2 text-sm text-white hover:bg-blue-700">Pipeline</a>
                <a href="{{ route('dashboard.recruitment') }}" class="block px-4 py-2 text-sm text-white hover:bg-blue-700">Applicants</a>
                @endif
                @if($isSeniorRecruiter)
                <a href="{{ route('roles.index') }}" class="block px-4 py-2 text-sm text-white hover:bg-blue-700">Manage Roles</a>
                @endif
            </div>
        </div>
        @endif
        

        <x-logout-button />
                
        
        <div class="flex items-center space-x-3">
                <a href="{{ ($isSeniorRecruiter || $isRecruiter) ? route('dashboard.recruiter') : route('dashboard') }}">
                   @if(Auth::user()->avatar)
                    <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="{{ Auth::user()->name }}"
                    style="width:40px;height:40px" class="object-cover rounded-full">
                    @else
                    <img src="{{ asset('storage/avatars/default-avatar.jpg') }}" alt="{{ Auth::user()->name }}"
                    style="width:40px;height:40px" class="object-cover rounded-full">
                    @endif
                </a>
        </div>

              @can('jobs.create')
        <x-button-link url="/jobs/create" bgClass="bg-yellow-500 hover:bg-yellow-600 text-black" icon="edit">Create Job </x-button-link>
        @endcan
    

        @else
        <x-nav-link url="/login" :active="request()->is('login')" >Login</x-nav-link>
        <x-nav-link url="/register" :active="request()->is('register')" >Register</x-nav-link>                   
        @endauth        
        </nav>

        {{-- Mobile Navigation --}}
        <button
            id="hamburger"
            class="text-white md:hidden flex items-center"
            @click="open = !open; if (!open) { processMobileOpen = false }"
        >
            <i class="fa fa-bars text-2xl"></i>
        </button>
    </div>
    <!-- Mobile Menu -->
    <nav
        id="mobile-menu"
        class="md:hidden bg-blue-900 text-white mt-5 pb-4 space-y-2"
        x-show="open"
        x-transition:enter.duration.100ms
        x-transition:leave.duration.100ms
        @click.away="open = false; processMobileOpen = false"
    >
    <x-nav-link url="/" :mobile="true" :active="request()->is('/')" >Home</x-nav-link>
    <x-nav-link url="/jobs" :mobile="true" :active="request()->is('jobs')" >All Jobs</x-nav-link>
        
    @auth
        @php
            $isSeniorRecruiter = auth()->user()?->hasRole('Senior Recruiter');
            $isRecruiter = auth()->user()?->hasRole('Recruiter');
            $canViewPipeline = auth()->user()?->can('pipeline.view');
            $showRecruiterProcessLinks = $canViewPipeline || $isRecruiter || $isSeniorRecruiter;
            $showProcessMenu = $showRecruiterProcessLinks || $isSeniorRecruiter;
            $showMyApplications = auth()->user()?->can('applications.view') && ! $isRecruiter && ! $isSeniorRecruiter;
        @endphp
        @if(! $isSeniorRecruiter && ! $isRecruiter)
        <x-nav-link url="{{ route('bookmarks') }}" :mobile="true" :active="request()->is('jobs/saved')" >Saved Jobs</x-nav-link>
        @endif
        @if($showMyApplications)
        <x-nav-link url="{{ route('applicants.my-applications') }}" :mobile="true" :active="request()->is('my-applications')" >My Applications</x-nav-link>
        @endif
        @if($isSeniorRecruiter || $isRecruiter)
        <x-nav-link url="{{ route('dashboard.recruiter') }}" :mobile="true" :active="request()->is('dashboard/recruiter')" >Dashboard</x-nav-link>
        @endif
        @if($showProcessMenu && ! $isSeniorRecruiter && ! $isRecruiter)
        <div class="px-4">
            <button
                type="button"
                class="flex w-full items-center justify-between rounded bg-blue-800 px-3 py-2 text-sm font-semibold"
                @click="processMobileOpen = !processMobileOpen"
                :aria-expanded="processMobileOpen.toString()"
            >
                <span>Process</span>
                <i class="fa fa-chevron-down text-xs"></i>
            </button>
            <div x-show="processMobileOpen" x-transition class="mt-1 space-y-1">
                @if($showRecruiterProcessLinks)
                <a href="{{ route('applicants.activity.livewire') }}" class="block rounded px-4 py-2 text-sm hover:bg-blue-700">Activity</a>
                <a href="{{ route('applicants.pipeline.livewire') }}" class="block rounded px-4 py-2 text-sm hover:bg-blue-700">Pipeline</a>
                <a href="{{ route('dashboard.recruitment') }}" class="block rounded px-4 py-2 text-sm hover:bg-blue-700">Applicants</a>
                @endif
                @if($isSeniorRecruiter)
                <a href="{{ route('roles.index') }}" class="block rounded px-4 py-2 text-sm hover:bg-blue-700">Manage Roles</a>
                @endif
            </div>
        </div>
        @endif
        
        @if(! $isSeniorRecruiter && ! $isRecruiter)
        <x-nav-link url="{{ route('dashboard') }}" :mobile="true" icon="gauge" :active="request()->is('dashboard')" >Dashboard</x-nav-link>
        @endif
            <x-logout-button class="pt-2" />

        
         @can('jobs.create')
        <x-button-link url="/jobs/create" bgClass="bg-yellow-500 hover:bg-yellow-600 text-black" icon="edit" :block> Create Job </x-button-link>
          @endcan



        @else
            <x-nav-link url="/login" :mobile="true" :active="request()->is('login')" >Login</x-nav-link>
        <x-nav-link url="/register" :mobile="true" :active="request()->is('register')" >Register</x-nav-link>
        @endauth
    </nav>
</header>
