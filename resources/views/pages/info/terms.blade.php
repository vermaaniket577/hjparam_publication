@extends('layouts.web')

@section('title', $page->meta_title ?? ($page->title ?? 'Terms of Service') . ' | HJParam Publication')
@section('meta_description', $page->meta_description ?? 'Official Terms of Service for HJParam Publication. Review the terms governing account usage, manuscript submissions, peer review, and open access publishing.')

@section('content')
    <div class="bg-slate-50 min-h-screen py-20 font-sans">
        <div class="container mx-auto px-4 lg:px-8">
            <div class="max-w-5xl mx-auto">

                <!-- Header Section -->
                <div class="mb-12 text-center">
                    <div
                        class="inline-flex items-center gap-2 px-4 py-1.5 bg-blue-50 text-blue-700 text-[10px] font-black uppercase tracking-[0.2em] rounded-full mb-6 border border-blue-100 shadow-sm">
                        Legal &amp; Governance
                    </div>
                    <h1 class="text-4xl md:text-6xl font-serif font-black text-slate-900 mb-6 tracking-tight">
                        Terms of <span class="text-blue-900 border-b-8 border-blue-100/50">Service</span>
                    </h1>
                    <p class="text-slate-500 text-lg font-medium max-w-2xl mx-auto leading-relaxed">
                        These Terms of Service govern your access to and use of HJParam Publication websites, journals,
                        conferences, and manuscript management services.
                    </p>
                    <div
                        class="mt-8 flex items-center justify-center gap-6 text-xs font-bold text-slate-400 uppercase tracking-widest">
                        <span>Effective Date: January 01, 2026</span>
                        <span class="w-1.5 h-1.5 bg-slate-300 rounded-full"></span>
                        <span>Version 2.0</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-4 gap-12">

                    <!-- Sidebar Navigation -->
                    <div class="hidden lg:block lg:col-span-1">
                        <div class="sticky top-32 space-y-2">
                            <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6 px-4">
                                Navigation</h4>
                            <nav class="space-y-1">
                                <a href="#acceptance"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">1. Acceptance of Terms</a>
                                <a href="#accounts"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">2. User Accounts</a>
                                <a href="#submissions"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">3. Submissions &amp; Review</a>
                                <a href="#intellectual-property"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">4. Licensing &amp; IP</a>
                                <a href="#fees"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">5. Fees &amp; Payments</a>
                                <a href="#conduct"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">6. Prohibited Conduct</a>
                                <a href="#termination"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">7. Account Deletion</a>
                                <a href="#liability"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">8. Limitation of Liability</a>
                                <a href="#contact"
                                    class="block px-4 py-3 text-sm font-bold text-slate-600 hover:text-blue-900 hover:bg-blue-50 rounded-xl transition-all border-l-4 border-transparent hover:border-blue-600">9. Contact Us</a>
                            </nav>

                            <div class="mt-12 p-6 bg-blue-900 rounded-3xl text-white shadow-xl shadow-blue-900/20">
                                <h5 class="text-xs font-black uppercase tracking-widest mb-3">Related Policies</h5>
                                <div class="space-y-2 text-[11px] text-blue-100/80">
                                    <a href="{{ route('privacy') }}" class="block hover:text-white underline">Privacy Policy</a>
                                    <a href="{{ route('policies.show', 'license-terms') }}" class="block hover:text-white underline">CC BY 4.0 License Terms</a>
                                    <a href="{{ route('delete-account') }}" class="block hover:text-white underline">Account Deletion</a>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Content Area -->
                    <div class="lg:col-span-3">
                        <div
                            class="bg-white rounded-[2.5rem] shadow-2xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                            @if(isset($page) && !empty(trim(strip_tags($page->content ?? ''))))
                                <div class="p-10 md:p-16 prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed">
                                    {!! $page->content !!}
                                </div>
                            @else
                            <div class="p-10 md:p-16 space-y-14">

                                <!-- 1. Acceptance of Terms -->
                                <section id="acceptance" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">01</span>
                                        Acceptance of Terms
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>By accessing or using <strong>HJParam Publication</strong> (<code>hjparam.com</code>)
                                            and any related academic portals, journal archives, or conference platforms, you
                                            agree to be bound by these Terms of Service and our
                                            <a href="{{ route('privacy') }}" class="text-blue-600 font-semibold hover:underline">Privacy Policy</a>.
                                        </p>
                                        <p>If you are using our services on behalf of an academic institution, research
                                            organization, or co-authors, you represent that you have the authority to bind
                                            that entity or those individuals to these terms.</p>
                                    </div>
                                </section>

                                <!-- 2. User Accounts -->
                                <section id="accounts" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">02</span>
                                        User Accounts &amp; Responsibilities
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>To submit manuscripts, serve as a peer reviewer, or access editorial tools, you
                                            must register for an account with accurate, complete, and up-to-date
                                            information.</p>
                                        <ul class="list-disc pl-6 space-y-2 text-base">
                                            <li>You are responsible for safeguarding your account credentials and all
                                                activities that occur under your account.</li>
                                            <li>You must notify us immediately at <a href="mailto:support@hjparam.com" class="text-blue-600 hover:underline">support@hjparam.com</a>
                                                if you suspect any unauthorized access.</li>
                                            <li>Accounts may not be transferred, sold, or shared for fraudulent
                                                authorship or peer-review manipulation.</li>
                                        </ul>
                                    </div>
                                </section>

                                <!-- 3. Manuscript Submissions & Peer Review -->
                                <section id="submissions" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">03</span>
                                        Manuscript Submissions &amp; Peer Review
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>All manuscripts submitted to HJParam journals or conferences must represent
                                            original scholarly work that is not under simultaneous consideration elsewhere
                                            and has not been previously published in whole or in substantial part.</p>
                                        <p>Authors warrant that all listed co-authors have consented to the submission, that
                                            all data and citations are accurate, and that appropriate ethical approvals have
                                            been obtained. Editorial decisions are made independently based on peer review
                                            and academic merit.</p>
                                    </div>
                                </section>

                                <!-- 4. Licensing & Intellectual Property -->
                                <section id="intellectual-property" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">04</span>
                                        Intellectual Property &amp; Open Access Licensing
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>Published articles are distributed under the <strong>Creative Commons Attribution
                                                4.0 International (CC BY 4.0)</strong> license unless otherwise stated.
                                            Authors retain copyright while granting HJParam Publication a non-exclusive
                                            right to publish, index, and archive the work.</p>
                                        <p>For full details on author copyright and reuse permissions, please review our
                                            <a href="{{ route('policies.show', 'license-terms') }}" class="text-blue-600 font-semibold hover:underline">License Terms &amp; Copyright Policy</a>.
                                        </p>
                                    </div>
                                </section>

                                <!-- 5. Fees & Payments -->
                                <section id="fees" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm">05</span>
                                        Article Processing Charges (APC) &amp; Payments
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>Where applicable, Article Processing Charges (APC) or conference registration fees
                                            are payable only after formal editorial acceptance. Payment details and fee
                                            schedules are transparently published on our
                                            <a href="{{ route('author.page', 'apc') }}" class="text-blue-600 font-semibold hover:underline">Publication Fees</a> page.
                                        </p>
                                        <p>Once an article has entered final production and DOI assignment, APCs are
                                            non-refundable except where required by applicable law or in cases of
                                            verified duplicate payment.</p>
                                    </div>
                                </section>

                                <!-- 6. Prohibited Conduct -->
                                <section id="conduct" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm">06</span>
                                        Prohibited Conduct &amp; Academic Integrity
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>Users must not engage in plagiarism, data fabrication, citation manipulation,
                                            unauthorized scraping, automated abuse, or attempts to compromise platform
                                            security. Violations may result in immediate manuscript rejection, article
                                            retraction, and account suspension.</p>
                                    </div>
                                </section>

                                <!-- 7. Account Termination & Deletion -->
                                <section id="termination" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-sm">07</span>
                                        Account Termination &amp; Deletion
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>You may permanently delete your account at any time using our
                                            <a href="{{ route('delete-account') }}" class="text-blue-600 font-semibold hover:underline">Delete Account</a> page.
                                            Please note that published scholarly articles, DOIs, and public authorship
                                            metadata form part of the permanent academic record and may be retained in
                                            accordance with publication ethics guidelines.
                                        </p>
                                    </div>
                                </section>

                                <!-- 8. Limitation of Liability -->
                                <section id="liability" class="scroll-mt-32">
                                    <h2 class="text-2xl font-serif font-black text-slate-900 mb-6 flex items-center gap-4">
                                        <span
                                            class="w-8 h-8 rounded-lg bg-slate-50 text-slate-600 flex items-center justify-center text-sm">08</span>
                                        Disclaimer &amp; Limitation of Liability
                                    </h2>
                                    <div class="prose prose-slate prose-lg max-w-none text-slate-600 leading-relaxed space-y-4">
                                        <p>Our platform is provided on an &ldquo;as is&rdquo; and &ldquo;as available&rdquo;
                                            basis. Views and findings expressed in published articles are solely those of
                                            the respective authors. To the fullest extent permitted by law, HJParam
                                            Publication disclaims all implied warranties and shall not be liable for any
                                            indirect, incidental, or consequential damages arising from your use of the
                                            website.</p>
                                    </div>
                                </section>

                                <!-- 9. Contact -->
                                <section id="contact" class="scroll-mt-32">
                                    <div
                                        class="bg-blue-50 rounded-3xl border border-blue-100 p-8 md:p-12 flex flex-col md:flex-row items-center gap-8">
                                        <div
                                            class="w-20 h-20 bg-blue-600 text-white rounded-full flex items-center justify-center shrink-0 shadow-lg shadow-blue-600/20">
                                            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                    stroke-width="2" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-xl font-serif font-black text-slate-900 mb-2">Legal &amp;
                                                Support Office</h3>
                                            <p class="text-slate-500 text-sm mb-4 leading-relaxed font-medium">For questions
                                                about these Terms of Service or institutional agreements, please reach out
                                                to our team.</p>
                                            <div class="flex flex-wrap gap-6">
                                                <a href="mailto:support@hjparam.com"
                                                    class="text-sm font-black text-blue-600 uppercase tracking-widest hover:text-blue-800 flex items-center gap-2">
                                                    support@hjparam.com
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path d="M17 8l4 4m0 0l-4 4m4-4H3" stroke-width="2.5" />
                                                    </svg>
                                                </a>
                                                <a href="{{ route('contact.index') }}"
                                                    class="text-sm font-black text-slate-700 uppercase tracking-widest hover:text-blue-600">
                                                    Contact Form &rarr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </section>

                            </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
