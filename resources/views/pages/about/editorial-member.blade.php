@extends('layouts.web')
@section('title', $member->name . ' — Editorial Board Profile | HJPARAM')
@section('meta_description', $member->name . ($member->affiliation ? ' (' . $member->affiliation . ')' : '') . ' - Editorial Board Member at HJPARAM Publication.')

@section('content')
    <div class="bg-slate-50 min-h-screen py-16 font-sans">
        <div class="container mx-auto px-4 lg:px-8 max-w-4xl">
            <div class="mb-6">
                <a href="{{ route('about.page', 'editorial-board') }}"
                   class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-700 hover:text-blue-900">
                    &larr; Back to Editorial Board
                </a>
            </div>

            <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                <div class="bg-gradient-to-r from-slate-900 to-blue-900 px-8 py-10 text-white flex flex-col sm:flex-row items-center sm:items-start gap-6">
                    @php
                        $initials = collect(explode(' ', trim($member->name)))->map(fn($n) => strtoupper(substr($n, 0, 1)))->take(2)->join('');
                    @endphp
                    @if($member->photo)
                        <img src="{{ $member->photo_url }}" alt="{{ $member->name }}"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                             class="w-28 h-28 rounded-2xl object-cover border-2 border-white/20 shadow-lg shrink-0">
                        <div class="w-28 h-28 bg-white/10 rounded-2xl items-center justify-center text-white text-3xl font-bold font-serif shrink-0" style="display: none;">
                            {{ $initials }}
                        </div>
                    @else
                        <div class="w-28 h-28 bg-white/10 rounded-2xl flex items-center justify-center text-white text-3xl font-bold font-serif shrink-0">
                            {{ $initials }}
                        </div>
                    @endif

                    <div class="text-center sm:text-left flex-1">
                        <span class="inline-block px-3 py-1 rounded-full bg-blue-500/20 border border-blue-400/30 text-blue-100 text-[11px] font-bold uppercase tracking-wider mb-2">
                            {{ $member->role }}
                        </span>
                        <h1 class="text-2xl md:text-3xl font-serif font-black text-white leading-tight">
                            {{ $member->name }}
                        </h1>
                        @if($member->designation)
                            <p class="text-blue-200 font-semibold text-sm mt-1">{{ $member->designation }}</p>
                        @endif
                        @if($member->affiliation)
                            <p class="text-slate-200 text-sm mt-1">{{ $member->affiliation }}</p>
                        @endif
                    </div>
                </div>

                <div class="p-8 md:p-10 space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                        @if($member->department)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Department</span>
                                <span class="font-semibold text-slate-800">{{ $member->department }}</span>
                            </div>
                        @endif
                        @if($member->country)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Country</span>
                                <span class="font-semibold text-slate-800">{{ $member->country }}</span>
                            </div>
                        @endif
                        @if($member->email)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Institutional Email</span>
                                <a href="mailto:{{ $member->email }}" class="font-mono font-bold text-blue-700 hover:underline">{{ $member->email }}</a>
                            </div>
                        @endif
                        @if($member->postal_address)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Official Postal Address</span>
                                <span class="text-slate-700">{{ $member->postal_address }}</span>
                            </div>
                        @endif
                    </div>

                    @if($member->bio)
                        <div>
                            <h2 class="text-lg font-serif font-bold text-slate-900 mb-2">Biography &amp; Research Domains</h2>
                            <p class="text-slate-600 text-sm leading-relaxed">{{ $member->bio }}</p>
                        </div>
                    @endif

                    @if(isset($appointments) && $appointments->isNotEmpty())
                        <div>
                            <h2 class="text-lg font-serif font-bold text-slate-900 mb-3">Journal Appointments</h2>
                            <div class="space-y-2">
                                @foreach($appointments as $appt)
                                    <div class="flex flex-wrap items-center justify-between gap-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200/70 text-sm">
                                        <div>
                                            @if($appt->journal)
                                                <a href="{{ route('journals.show', $appt->journal->slug) }}" class="font-bold text-slate-900 hover:text-blue-700">
                                                    {{ $appt->journal->title }}
                                                </a>
                                            @else
                                                <span class="font-bold text-slate-900">HJPARAM Central Editorial Board</span>
                                            @endif
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-bold">
                                            {{ $appt->role }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
                        @if(!empty($member->profile_url))
                            <a href="{{ $member->profile_url }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-sm transition">
                                Visit Institutional Profile &nearr;
                            </a>
                        @endif
                        @if($member->email)
                            <a href="mailto:{{ $member->email }}"
                               class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-sm transition">
                                Contact Editor
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
