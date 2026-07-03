@props(['job'])
@php $expired = $job->isExpired(); @endphp
<div class="rounded-lg shadow-md bg-white p-4 {{ $expired ? 'opacity-75' : '' }}">
                    <div class="flex items-center space-between gap-4">
                        @if($job->company_logo_url)
                        <img src="{{ $job->company_logo_url }}" alt="{{ $job->company_name }}" class="w-14">
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-xl font-semibold">{{ $job->title }}</h2>
                                @if($expired)
                                    <span class="text-xs font-semibold bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded-full whitespace-nowrap">Closed</span>
                                @elseif($job->expires_at)
                                    <span class="text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full whitespace-nowrap">
                                        Closes {{ $job->expires_at->format('d M') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-500">{{ $job->job_type }}</p>
                        </div>
                    </div>
                    <p class="text-gray-700 text-lg mt-2">
                       {{ Str::limit($job->description, 100) }}
                    </p>
                    <ul class="my-4 bg-gray-100 p-4 rounded">
                        <li class="mb-2"><strong>Salary:</strong> {{ is_null($job->salary) ? 'N/A' : '$' . number_format((float) $job->salary) }}</li>
                        <li class="mb-2"><strong>CTC:</strong> {{ is_null($job->ctc_lpa) ? 'N/A' : number_format((float) $job->ctc_lpa, 1) . ' LPA' }}</li>
                        <li class="mb-2">
                            <strong>Location:</strong> {{ $job->city }}, {{ $job->state }}

                            @if($job->remote)
<span class="text-xs bg-green-500 text-white rounded-full px-2 py-1 ml-2">Remote</span>
                            @else
                    
                            <span class="text-xs bg-red-500 text-white rounded-full px-2 py-1 ml-2">On-site</span>
                            @endif
                            
                        </li>
                        
                        @if($job->tags)
                        <li class="mb-2">
                            <strong>Tags:</strong> {{ucwords(str_replace(',', ', ', $job->tags)) }}
                        </li>
                        @endif
                        @if($job->expires_at)
                        <li class="mb-2">
                            <strong>Deadline:</strong>
                            <span class="{{ $expired ? 'text-red-600 font-semibold' : 'text-amber-700' }}">
                                {{ $job->expires_at->format('d M Y') }}{{ $expired ? ' · Closed' : '' }}
                            </span>
                        </li>
                        @endif
                    </ul>
                    <a href="{{ route('jobs.show', $job) }}" class="block w-full text-center px-5 py-2.5 shadow-sm rounded border text-base font-medium {{ $expired ? 'text-gray-500 bg-gray-100 hover:bg-gray-200' : 'text-indigo-700 bg-indigo-100 hover:bg-indigo-200' }}">
                        {{ $expired ? 'View (Closed)' : 'Details' }}
                    </a>
                </div>
