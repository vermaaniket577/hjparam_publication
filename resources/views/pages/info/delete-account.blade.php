@extends('layouts.web')

@section('title', $page->meta_title ?? ($page->title ?? 'Delete Account') . ' | HJParam Publication')
@section('meta_description', $page->meta_description ?? 'Permanently delete your HJParam Publication account or submit a data and account deletion request.')

@section('content')
    <div class="bg-slate-50 min-h-screen py-20 font-sans">
        <div class="container mx-auto px-4 lg:px-8">
            <div class="max-w-4xl mx-auto">

                <!-- Header Section -->
                <div class="mb-12 text-center">
                    <div
                        class="inline-flex items-center gap-2 px-4 py-1.5 bg-red-50 text-red-700 text-[10px] font-black uppercase tracking-[0.2em] rounded-full mb-6 border border-red-100 shadow-sm">
                        Account &amp; Data Privacy
                    </div>
                    <h1 class="text-4xl md:text-5xl font-serif font-black text-slate-900 mb-6 tracking-tight">
                        Delete Your <span class="text-red-700 border-b-8 border-red-100/70">Account</span>
                    </h1>
                    <p class="text-slate-500 text-lg font-medium max-w-2xl mx-auto leading-relaxed">
                        You have full control over your personal data. Delete your HJParam Publication account
                        immediately when signed in, or submit a verified deletion request below.
                    </p>
                </div>

                @if(session('success'))
                    <div class="mb-8 p-6 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-900 shadow-sm">
                        <div class="flex items-start gap-3">
                            <svg class="w-6 h-6 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <h3 class="font-bold text-base">Deletion Request Received</h3>
                                <p class="text-sm text-emerald-800 mt-1">{{ session('success') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="space-y-8">
                    <!-- What Happens Info Card -->
                    @if(isset($page) && !empty(trim(strip_tags($page->content ?? ''))))
                        <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-slate-100 p-8 md:p-10 prose prose-slate max-w-none text-slate-600 leading-relaxed">
                            {!! $page->content !!}
                        </div>
                    @else
                    <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-slate-100 p-8 md:p-10">
                        <h2 class="text-xl font-serif font-black text-slate-900 mb-4">What happens when you delete your account?</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-slate-600 leading-relaxed">
                            <div class="p-5 rounded-2xl bg-red-50/60 border border-red-100">
                                <h3 class="font-bold text-red-900 mb-2">Permanently Removed</h3>
                                <ul class="list-disc pl-5 space-y-1.5">
                                    <li>Your user profile, login credentials, and session tokens.</li>
                                    <li>Personal contact details (phone, bio, saved preferences).</li>
                                    <li>Draft or unpublished account-linked dashboard access.</li>
                                </ul>
                            </div>
                            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200">
                                <h3 class="font-bold text-slate-900 mb-2">Retained for Academic Integrity</h3>
                                <ul class="list-disc pl-5 space-y-1.5">
                                    <li>Published journal articles, DOIs, and public authorship metadata.</li>
                                    <li>Issued publication/conference certificates for verification records.</li>
                                    <li>Financial/APC transaction records required by tax and accounting laws.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endif

                    @auth
                        <!-- Authenticated Self-Service Immediate Deletion -->
                        <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-red-200 p-8 md:p-10">
                            <div class="flex items-center justify-between flex-wrap gap-4 mb-6 pb-6 border-b border-slate-100">
                                <div>
                                    <span class="text-xs font-black uppercase tracking-widest text-red-600">Signed in as</span>
                                    <h2 class="text-xl font-bold text-slate-900 mt-1">{{ auth()->user()->name }} ({{ auth()->user()->email }})</h2>
                                </div>
                                <a href="{{ route('profile.edit') }}" class="text-xs font-bold text-blue-600 hover:underline">
                                    &larr; Back to Profile Settings
                                </a>
                            </div>

                            <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-6"
                                onsubmit="return confirm('Are you absolutely sure you want to permanently delete your account? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')

                                <div>
                                    <label for="password" class="block text-sm font-bold text-slate-700 mb-2">
                                        Confirm Your Password to Permanently Delete Account
                                    </label>
                                    <input id="password" name="password" type="password" required
                                        placeholder="Enter your current password"
                                        class="w-full max-w-md px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                    @if($errors->userDeletion->has('password'))
                                        <p class="mt-2 text-sm font-semibold text-red-600">
                                            {{ $errors->userDeletion->first('password') }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-4">
                                    <button type="submit"
                                        class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-red-600/20 transition-all">
                                        Permanently Delete My Account
                                    </button>
                                    <a href="{{ route('dashboard') }}"
                                        class="px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm rounded-xl transition-all">
                                        Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    @else
                        <!-- Guest: Option 1 (Sign In) & Option 2 (Public Deletion Request Form) -->
                        <div class="bg-white rounded-[2rem] shadow-xl shadow-slate-200/50 border border-slate-100 p-8 md:p-10">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-8 mb-8 border-b border-slate-100">
                                <div>
                                    <h2 class="text-xl font-serif font-black text-slate-900">Option 1: Immediate Self-Service Deletion</h2>
                                    <p class="text-sm text-slate-500 mt-1">Sign in to your account to delete it immediately in one step.</p>
                                </div>
                                <a href="{{ route('login') }}"
                                    class="inline-flex items-center justify-center px-6 py-3 bg-blue-900 hover:bg-blue-800 text-white font-bold text-sm rounded-xl shadow-md transition-all shrink-0">
                                    Sign In to Delete Account &rarr;
                                </a>
                            </div>

                            <div>
                                <h2 class="text-xl font-serif font-black text-slate-900 mb-2">Option 2: Submit an Account Deletion Request</h2>
                                <p class="text-sm text-slate-500 mb-6">
                                    If you cannot sign in or are requesting deletion from a mobile app or external portal,
                                    submit your registered email below. Our Data Protection Office will verify and process
                                    your request within 7 business days.
                                </p>

                                <form method="POST" action="{{ route('delete-account.store') }}" class="space-y-5">
                                    @csrf
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <div>
                                            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Full Name *</label>
                                            <input type="text" id="name" name="name" value="{{ old('name') }}" required
                                                placeholder="Dr. / Prof. / Author Name"
                                                class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            @error('name')
                                                <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p>
                                            @enderror
                                        </div>
                                        <div>
                                            <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Registered Email Address *</label>
                                            <input type="email" id="email" name="email" value="{{ old('email') }}" required
                                                placeholder="you@institution.edu"
                                                class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                                            @error('email')
                                                <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <div>
                                        <label for="reason" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Reason or Additional Details (Optional)</label>
                                        <textarea id="reason" name="reason" rows="3"
                                            placeholder="Optional notes regarding your account or specific data deletion request..."
                                            class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('reason') }}</textarea>
                                        @error('reason')
                                            <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <input type="checkbox" id="confirm_deletion" name="confirm_deletion" value="1" required
                                            class="mt-1 rounded border-slate-300 text-red-600 focus:ring-red-500">
                                        <label for="confirm_deletion" class="text-sm text-slate-600">
                                            I understand that deleting my account is permanent and cannot be reversed, while
                                            published scholarly metadata remains part of the permanent academic record.
                                        </label>
                                    </div>
                                    @error('confirm_deletion')
                                        <p class="text-xs text-red-600 font-semibold">{{ $message }}</p>
                                    @enderror

                                    <div>
                                        <button type="submit"
                                            class="px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-red-600/20 transition-all">
                                            Submit Account Deletion Request
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endauth

                    <div class="text-center text-xs text-slate-400 font-medium pt-4">
                        Need help? Contact our Data Protection Office at
                        <a href="mailto:privacy@hjparam.com" class="text-blue-600 hover:underline font-bold">privacy@hjparam.com</a>
                        &middot;
                        <a href="{{ route('privacy') }}" class="text-blue-600 hover:underline font-bold">Privacy Policy</a>
                        &middot;
                        <a href="{{ route('terms') }}" class="text-blue-600 hover:underline font-bold">Terms of Service</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
