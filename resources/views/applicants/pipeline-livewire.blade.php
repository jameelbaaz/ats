<x-recruiter-layout>
    @push('styles')
        @livewireStyles
    @endpush

    <livewire:applicants.pipeline-board-livewire />

    @push('scripts')
        @livewireScripts
    @endpush
</x-recruiter-layout>
