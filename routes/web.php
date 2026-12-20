<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CitationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\Public\ConferenceController as PublicConferenceController;
use App\Http\Controllers\CertificateController;
use Illuminate\Support\Facades\Route;

// Ecosystem Modules are handled in routes/ecosystem.php

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/search', [\App\Http\Controllers\SearchController::class, 'index'])->name('search');
Route::get('/advanced-search', [\App\Http\Controllers\SearchController::class, 'advanced'])->name('search.advanced');

// Navigation Routes
Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
Route::get('/journals/subjects', [JournalController::class, 'subjects'])->name('journals.subjects');
Route::get('/journals/{slug}', [JournalController::class, 'show'])->name('journals.show');
Route::get('/journals/{slug}/v{volume}/i{issue}', [JournalController::class, 'issue'])->name('journals.issue');

// Public Conference Routes
Route::get('/conferences', [PublicConferenceController::class, 'index'])->name('conferences.index');
Route::get('/conferences/category/{slug}', [PublicConferenceController::class, 'category'])->name('conferences.category');
Route::get('/conferences/search/live', [PublicConferenceController::class, 'search'])->name('conferences.search.live');
Route::get('/conferences/{slug}', [PublicConferenceController::class, 'show'])->name('conferences.show');
Route::post('/conferences/{slug}/enquiry', [PublicConferenceController::class, 'enquire'])->name('conferences.enquiry');
Route::get('/conferences/{slug}/submit', [PublicConferenceController::class, 'submitPaper'])->name('conferences.submit');
Route::post('/conferences/{slug}/submit', [PublicConferenceController::class, 'storeSubmission'])->name('conferences.submit.store');

// Certificates Public Routes
Route::get('/certificates/attendee/{submission}', [CertificateController::class, 'attendee'])->name('certificates.attendee');
Route::get('/certificates/presentation/{submission}', [CertificateController::class, 'presentation'])->name('certificates.presentation');
Route::get('/certificates/publication/{certificate}', [CertificateController::class, 'show'])->name('certificates.publication.show');
Route::get('/certificates/appointment/{certificate}', [CertificateController::class, 'showAppointment'])->name('certificates.appointment.show');
Route::get('/editorial-board/{member}/certificate', [CertificateController::class, 'forEditorialMember'])->name('certificates.editorial.member');
Route::get('/users/{user}/appointment-certificate', [CertificateController::class, 'forUserAppointment'])->name('certificates.user.appointment');
Route::post('/certificates/{certificate}/update', [CertificateController::class, 'update'])->name('certificates.update');
Route::get('/submissions/{submission}/certificate', [CertificateController::class, 'forSubmission'])->name('certificates.publication.submission');
Route::get('/articles/{article}/certificate', [CertificateController::class, 'forArticle'])->name('certificates.publication.article');
Route::get('/certificates/verify/{code}', [CertificateController::class, 'verify'])->name('certificates.verify');

Route::get('/topics', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'topics')->name('topics.index');
Route::get('/topics/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'topics')->name('topics.show');

Route::get('/info/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'info')->name('info.page');

// Direct Legal & Account Deletion Pages
Route::get('/privacy', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'info')->defaults('slug', 'privacy')->name('privacy');
Route::get('/terms', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'info')->defaults('slug', 'terms')->name('terms');
Route::get('/delete-account', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'info')->defaults('slug', 'delete-account')->name('delete-account');
Route::post('/delete-account', [\App\Http\Controllers\Public\ContactController::class, 'storeDeletionRequest'])->name('delete-account.store');

Route::get('/author/guidelines', [\App\Http\Controllers\PageController::class, 'guidelines'])->name('author.guidelines');
Route::get('/author/submit', [SubmissionController::class, 'create'])->middleware('auth')->name('author.submit');

// Author Downloads (Self-contained, no external controller dependency)
Route::get('/author/download/copyright-form', function () {
    $file = public_path('downloads/HJPARAM_Copyright_Form.doc');
    if (!file_exists($file)) {
        $file = base_path('public/downloads/HJPARAM_Copyright_Form.doc');
    }
    if (file_exists($file)) {
        return response()->download($file, 'HJPARAM_Copyright_Transfer_Form.doc', [
            'Content-Type' => 'application/msword',
        ]);
    }
    abort(404, 'Copyright form not found.');
})->name('author.download.copyright-form');

Route::get('/author/download/article-template', function () {
    // Prefer docx if available, fallback to doc
    $file = public_path('downloads/HJPARAM_Article_Template.docx');
    if (!file_exists($file)) {
        $file = base_path('public/downloads/HJPARAM_Article_Template.docx');
    }
    if (file_exists($file)) {
        return response()->download($file, 'HJPARAM_Manuscript_Template.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    $fileDoc = public_path('downloads/HJPARAM_Article_Template.doc');
    if (!file_exists($fileDoc)) {
        $fileDoc = base_path('public/downloads/HJPARAM_Article_Template.doc');
    }
    if (file_exists($fileDoc)) {
        return response()->download($fileDoc, 'HJPARAM_Manuscript_Template.doc', [
            'Content-Type' => 'application/msword',
        ]);
    }
    abort(404, 'Article template not found.');
})->name('author.download.article-template');

Route::get('/author/download/docx-template', function () {
    $file = public_path('downloads/HJPARAM_Article_Template.docx');
    if (!file_exists($file)) {
        $file = base_path('public/downloads/HJPARAM_Article_Template.docx');
    }
    if (!file_exists($file)) {
        $file = public_path('downloads/HJPARAM_Article_Template.doc');
    }
    if (!file_exists($file)) {
        $file = base_path('public/downloads/HJPARAM_Article_Template.doc');
    }
    if (file_exists($file)) {
        $filename = str_ends_with($file, '.docx') ? 'HJPARAM_Manuscript_Template.docx' : 'HJPARAM_Manuscript_Template.doc';
        $mime = str_ends_with($file, '.docx') ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/msword';
        return response()->download($file, $filename, ['Content-Type' => $mime]);
    }
    abort(404, 'Word DOCX template not found.');
})->name('author.download.docx-template');

Route::get('/author/download/latex-template', function () {
    $file = public_path('downloads/HJPARAM_LaTeX_Template.zip');
    if (!file_exists($file)) {
        $file = base_path('public/downloads/HJPARAM_LaTeX_Template.zip');
    }
    // Also look for any zip starting with latex or template in downloads
    if (!file_exists($file)) {
        $zips = glob(public_path('downloads/*latex*.zip'));
        if (!empty($zips)) {
            $file = $zips[0];
        }
    }
    if (file_exists($file)) {
        return response()->download($file, 'HJPARAM_LaTeX_Template.zip', [
            'Content-Type' => 'application/zip',
        ]);
    }
    return back()->with('info', 'The LaTeX Template package is being finalized and will be available for download shortly. In the meantime, please use the Word DOCX template.');
})->name('author.download.latex-template');

Route::get('/downloads/copyright-form', fn() => redirect()->route('author.download.copyright-form'))->name('downloads.copyright-form');
Route::get('/downloads/article-template', fn() => redirect()->route('author.download.article-template'))->name('downloads.article-template');
Route::get('/downloads/docx-template', fn() => redirect()->route('author.download.docx-template'))->name('downloads.docx-template');
Route::get('/downloads/latex-template', fn() => redirect()->route('author.download.latex-template'))->name('downloads.latex-template');

Route::get('/author/sample-certificate', function () {
    return view('certificates.sample');
})->name('author.sample-certificate');

Route::get('/author/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'author')->name('author.page');

// Journal Policies Routes
Route::get('/policies', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'policies')->defaults('slug', 'index')->name('policies.index');
Route::redirect('/policies/disclamier', '/policies/disclaimer');
Route::get('/policies/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'policies')->name('policies.show');

// Initiatives Routes
Route::get('/initiatives/join-us', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'initiatives')->defaults('slug', 'join-us')->name('initiatives.join-us');
Route::post('/initiatives/join-us', [\App\Http\Controllers\InitiativeController::class, 'storeJoinUs'])->name('initiatives.join-us.store');
Route::get('/initiatives/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'initiatives')->name('initiatives.show');
Route::get('/about', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'about')->defaults('slug', 'about')->name('about');
Route::get('/about/editorial-board/{member}', [\App\Http\Controllers\PageController::class, 'editorialMember'])->name('editorial-board.member');
Route::get('/about/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->defaults('category', 'about')->name('about.page');

// Public Blog Routes
Route::get('/blogs', [\App\Http\Controllers\Public\BlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{slug}', [\App\Http\Controllers\Public\BlogController::class, 'show'])->name('blogs.show');
Route::get('/blog', fn() => redirect()->route('blogs.index'))->name('blog.index');
Route::get('/blog/{slug}', fn($slug) => redirect()->route('blogs.show', $slug));

// Public Contact Routes
Route::get('/contact', [\App\Http\Controllers\Public\ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [\App\Http\Controllers\Public\ContactController::class, 'store'])->name('contact.store');

// Article Routes
Route::get('/journals/{journalSlug}/{articleSlug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/articles/{id}/download', [ArticleController::class, 'download'])->name('articles.download');
Route::get('/articles/{id}/manuscript', [ArticleController::class, 'downloadManuscript'])->name('articles.manuscript');
Route::get('/articles/{article}/bibtex', [CitationController::class, 'downloadBibtex'])->name('articles.bibtex');

// Payment Gateway & Offline APC / Fee Routes
Route::get('/pay-fee', [\App\Http\Controllers\PaymentController::class, 'create'])->name('payments.create');
Route::post('/pay-fee', [\App\Http\Controllers\PaymentController::class, 'store'])->name('payments.store');
Route::post('/pay-fee/initiate', [\App\Http\Controllers\PaymentController::class, 'initiateOnlinePayment'])->name('payments.online.initiate');
Route::post('/pay-fee/verify-online', [\App\Http\Controllers\PaymentController::class, 'verifyOnlinePayment'])->name('payments.online.verify');
Route::get('/pay-fee/receipt/{payment}', [\App\Http\Controllers\PaymentController::class, 'receipt'])->name('payments.receipt');
Route::get('/pay-fee/settings', [\App\Http\Controllers\PaymentController::class, 'settings'])->name('payments.settings');

// Dashboard & Authenticated Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $counts = [
            'active_submissions' => $user->submissions()->whereNotIn('status', ['published', 'rejected'])->count(),
            'pending_reviews' => $user->reviews()->whereNull('completed_at')->count(),
            'published_articles' => $user->submissions()->where('status', 'published')->count(),
        ];
        $recentSubmissions = $user->submissions()->with(['conference', 'journal'])->latest()->limit(10)->get();
        return view('dashboard', compact('counts', 'recentSubmissions'));
    })->name('dashboard');

    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submission.index');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submission.show');
    Route::get('/submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submission.download');
    Route::get('/submissions/{submission}/copyright', [SubmissionController::class, 'copyright'])->name('submission.copyright');
    Route::get('/submissions/{submission}/copyright/download-file', [SubmissionController::class, 'downloadCopyrightFile'])->name('submission.copyright.download-file');
    Route::post('/submissions/{submission}/copyright/upload', [SubmissionController::class, 'uploadCopyrightFile'])->name('submission.copyright.upload');
    Route::get('/submit', [SubmissionController::class, 'create'])->name('submission.create');
    Route::post('/submit', [SubmissionController::class, 'store'])->name('submission.store');

    // Author Fee Payment & Resubmission
    Route::get('/submissions/{submission}/payment', [PublicConferenceController::class, 'showPayment'])->name('submissions.payment');
    Route::post('/submissions/{submission}/payment', [PublicConferenceController::class, 'storePayment'])->name('submissions.payment.store');
    Route::get('/submissions/{submission}/resubmit', [PublicConferenceController::class, 'resubmit'])->name('submissions.resubmit');
    Route::post('/submissions/{submission}/resubmit', [PublicConferenceController::class, 'storeResubmit'])->name('submissions.resubmit.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Reviewer Routes
    Route::resource('reviews', \App\Http\Controllers\ReviewController::class)->only(['index', 'show', 'update']);
});

// Admin Routes
Route::redirect('/admin', '/admin/dashboard');
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::match(['get', 'post'], 'users/{user}/accept-reviewer', [\App\Http\Controllers\Admin\UserController::class, 'acceptReviewer'])->name('users.accept-reviewer');
    Route::match(['get', 'post'], 'users/{user}/reject-reviewer', [\App\Http\Controllers\Admin\UserController::class, 'rejectReviewer'])->name('users.reject-reviewer');
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
    Route::post('journals/{journal}/toggle-status', [\App\Http\Controllers\Admin\JournalController::class, 'toggleStatus'])->name('journals.toggle-status');
    Route::resource('journals', \App\Http\Controllers\Admin\JournalController::class);
    // Journal Volumes & Issues Management
    Route::get('journals/{journal}/volumes', [\App\Http\Controllers\Admin\VolumeController::class, 'index'])->name('journals.volumes.index');
    Route::post('journals/{journal}/volumes', [\App\Http\Controllers\Admin\VolumeController::class, 'store'])->name('journals.volumes.store');
    Route::put('journals/{journal}/volumes/{volume}', [\App\Http\Controllers\Admin\VolumeController::class, 'update'])->name('journals.volumes.update');
    Route::delete('journals/{journal}/volumes/{volume}', [\App\Http\Controllers\Admin\VolumeController::class, 'destroy'])->name('journals.volumes.destroy');
    Route::post('volumes/{volume}/issues', [\App\Http\Controllers\Admin\VolumeController::class, 'storeIssue'])->name('volumes.issues.store');
    Route::put('volumes/{volume}/issues/{issue}', [\App\Http\Controllers\Admin\VolumeController::class, 'updateIssue'])->name('volumes.issues.update');
    Route::delete('volumes/{volume}/issues/{issue}', [\App\Http\Controllers\Admin\VolumeController::class, 'destroyIssue'])->name('volumes.issues.destroy');

    // Journal Editorial Team & Responsibilities Management
    Route::get('journals/{journal}/editorial', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'index'])->name('journals.editorial.index');
    Route::post('journals/{journal}/editorial', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'store'])->name('journals.editorial.store');
    Route::put('journals/{journal}/editorial/{member}', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'update'])->name('journals.editorial.update');
    Route::delete('journals/{journal}/editorial/{member}', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'destroy'])->name('journals.editorial.destroy');
    Route::post('journals/{journal}/editorial/responsibilities', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'updateResponsibilities'])->name('journals.editorial.responsibilities');

    // Central Editorial Board Management & Page Settings
    Route::get('editorial-board', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'manageAll'])->name('editorial-board.index');
    Route::post('editorial-board', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'storeGlobal'])->name('editorial-board.store');
    Route::put('editorial-board/{member}', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'updateGlobal'])->name('editorial-board.update');
    Route::delete('editorial-board/{member}', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'destroyGlobal'])->name('editorial-board.destroy');
    Route::post('editorial-board/settings', [\App\Http\Controllers\Admin\EditorialBoardController::class, 'updatePageSettings'])->name('editorial-board.settings');

    // Journal Paper Authors Management (Central Hub, Per-Journal & Per-Article)
    Route::get('authors', [\App\Http\Controllers\Admin\AuthorController::class, 'index'])->name('authors.index');
    Route::get('journals/{journal}/authors', [\App\Http\Controllers\Admin\AuthorController::class, 'journalAuthors'])->name('journals.authors.index');
    Route::get('articles/{article}/authors', [\App\Http\Controllers\Admin\AuthorController::class, 'manage'])->name('articles.authors.manage');
    Route::put('articles/{article}/authors', [\App\Http\Controllers\Admin\AuthorController::class, 'sync'])->name('articles.authors.sync');
    Route::post('articles/{article}/authors', [\App\Http\Controllers\Admin\AuthorController::class, 'store'])->name('articles.authors.store');
    Route::delete('articles/{article}/authors/{author}', [\App\Http\Controllers\Admin\AuthorController::class, 'destroy'])->name('articles.authors.destroy');

    Route::post('articles/{article}/toggle-publish', [\App\Http\Controllers\Admin\ArticleController::class, 'togglePublish'])->name('articles.toggle-publish');
    Route::resource('articles', \App\Http\Controllers\Admin\ArticleController::class);

    // Admin Conference Management
    Route::resource('conferences', \App\Http\Controllers\Admin\ConferenceController::class);
    Route::post('conferences/{conference}/toggle-featured', [\App\Http\Controllers\Admin\ConferenceController::class, 'toggleFeatured'])->name('conferences.toggle-featured');

    // Admin Submissions & Publication Lifecycle
    Route::post('submissions/{submission}/publish', [\App\Http\Controllers\Admin\SubmissionController::class, 'publishToJournal'])->name('submissions.publish');
    Route::get('submissions/{submission}/view', [\App\Http\Controllers\Admin\SubmissionController::class, 'view'])->name('submissions.view');
    Route::get('submissions/{submission}/download', [\App\Http\Controllers\Admin\SubmissionController::class, 'download'])->name('submissions.download');
    Route::post('submissions/{submission}/assign', [\App\Http\Controllers\Admin\SubmissionController::class, 'assign'])->name('submissions.assign');
    Route::post('submissions/{submission}/decision', [\App\Http\Controllers\Admin\SubmissionController::class, 'decision'])->name('submissions.decision');
    Route::post('submissions/{submission}/verify-payment', [\App\Http\Controllers\Admin\SubmissionController::class, 'verifyPayment'])->name('submissions.verify-payment');
    Route::post('submissions/{submission}/schedule-presentation', [\App\Http\Controllers\Admin\SubmissionController::class, 'schedulePresentation'])->name('submissions.schedule-presentation');
    Route::post('submissions/{submission}/mark-attendance', [\App\Http\Controllers\Admin\SubmissionController::class, 'markAttendance'])->name('submissions.mark-attendance');
    Route::post('submissions/{submission}/generate-certificate', [\App\Http\Controllers\Admin\SubmissionController::class, 'generateCertificate'])->name('submissions.generate-certificate');
    Route::resource('submissions', \App\Http\Controllers\Admin\SubmissionController::class);
    
    Route::resource('reviews', \App\Http\Controllers\Admin\ReviewController::class)->only(['index', 'destroy']);

    // System Routes
    Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');

    // Content & Taxonomy Management
    Route::resource('topics', \App\Http\Controllers\Admin\TopicController::class)->except(['show', 'create', 'edit']);
    Route::resource('pages', \App\Http\Controllers\Admin\PageController::class)->except(['show']);
    Route::resource('partners', \App\Http\Controllers\Admin\PartnerController::class);
    Route::resource('news', \App\Http\Controllers\Admin\NewsController::class);
    Route::resource('blogs', \App\Http\Controllers\Admin\BlogController::class);
    Route::post('blogs/{blog}/toggle-publish', [\App\Http\Controllers\Admin\BlogController::class, 'togglePublish'])->name('blogs.toggle-publish');
    Route::resource('countries', \App\Http\Controllers\Admin\CountryController::class);
    Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class);
    Route::resource('contacts', \App\Http\Controllers\Admin\ContactController::class)->names('contact-messages')->only(['index', 'show', 'destroy']);
    Route::post('contacts/{contactMessage}/accept', [\App\Http\Controllers\Admin\ContactController::class, 'acceptApplication'])->name('admin.contact-messages.accept');
    Route::get('contact-messages-alias', fn() => redirect()->route('admin.contact-messages.index'))->name('contacts.index');
    Route::get('account-deletions', [\App\Http\Controllers\Admin\AccountDeletionController::class, 'index'])->name('account-deletions.index');
    Route::post('account-deletions/{accountDeletion}/approve', [\App\Http\Controllers\Admin\AccountDeletionController::class, 'approve'])->name('account-deletions.approve');
    Route::post('account-deletions/{accountDeletion}/reject', [\App\Http\Controllers\Admin\AccountDeletionController::class, 'reject'])->name('account-deletions.reject');
    Route::delete('account-deletions/{accountDeletion}', [\App\Http\Controllers\Admin\AccountDeletionController::class, 'destroy'])->name('account-deletions.destroy');
    Route::resource('subscriptions', \App\Http\Controllers\Admin\SubscriptionController::class)->only(['index', 'update', 'destroy']);

    // System Migration Runner Helper
    Route::match(['get', 'post'], '/run-migrations', function () {
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $output = \Illuminate\Support\Facades\Artisan::output();

            // Ensure certificates table and required columns exist
            \App\Services\CertificateIssuanceService::ensureTableExists();
            \App\Models\Article::ensureManuscriptColumns();
            if (\Illuminate\Support\Facades\Schema::hasTable('editorial_boards') && !\Illuminate\Support\Facades\Schema::hasColumn('editorial_boards', 'designation')) {
                \Illuminate\Support\Facades\Schema::table('editorial_boards', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('designation')->nullable()->after('affiliation');
                });
            }

            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            $cacheOutput = \Illuminate\Support\Facades\Artisan::output();

            $html = '<!DOCTYPE html><html><head><title>Database Migrations</title><meta name="viewport" content="width=device-width, initial-scale=1.0"><style>body{background:#0f172a;color:#f8fafc;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;padding:24px;line-height:1.5;max-width:850px;margin:40px auto;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.5);}h1{color:#38bdf8;font-size:20px;margin-bottom:16px;border-bottom:1px solid #334155;padding-bottom:10px;}pre{background:#1e293b;padding:16px;border-radius:8px;overflow-x:auto;color:#4ade80;font-size:13px;white-space:pre-wrap;}a{display:inline-block;margin-top:16px;padding:10px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;}a:hover{background:#1d4ed8;}</style></head><body>';
            $html .= '<h1>Database Migrations &amp; Cache Status</h1>';
            $html .= '<p style="color:#94a3b8;margin-bottom:6px;"><strong>Artisan Migrate Output:</strong></p><pre>' . htmlspecialchars($output ?: 'All migrations are already up to date.') . '</pre>';
            $html .= '<p style="color:#94a3b8;margin-bottom:6px;margin-top:16px;"><strong>Cache Clear Output:</strong></p><pre>' . htmlspecialchars($cacheOutput ?: 'Cache cleared.') . '</pre>';
            $html .= '<a href="' . route('admin.dashboard') . '">&larr; Return to Admin Dashboard</a>';
            $html .= '</body></html>';

            return response($html);
        } catch (\Throwable $e) {
            $html = '<!DOCTYPE html><html><head><title>Migration Failed</title><meta name="viewport" content="width=device-width, initial-scale=1.0"><style>body{background:#0f172a;color:#f8fafc;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;padding:24px;line-height:1.5;max-width:850px;margin:40px auto;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.5);}h1{color:#f87171;font-size:20px;margin-bottom:16px;border-bottom:1px solid #334155;padding-bottom:10px;}pre{background:#1e293b;padding:16px;border-radius:8px;overflow-x:auto;color:#ef4444;font-size:13px;white-space:pre-wrap;}a{display:inline-block;margin-top:16px;padding:10px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;}a:hover{background:#1d4ed8;}</style></head><body>';
            $html .= '<h1>Migration Failed</h1>';
            $html .= '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
            $html .= '<a href="' . route('admin.dashboard') . '">&larr; Return to Admin Dashboard</a>';
            $html .= '</body></html>';

            return response($html, 500);
        }
    })->name('run-migrations');

    // System Cache Clear Helper
    Route::match(['get', 'post'], '/clear-cache', function () {
        try {
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            $output = \Illuminate\Support\Facades\Artisan::output();
            return back()->with('success', 'System cache cleared successfully! ' . ($output ?: 'Done'));
        } catch (\Exception $e) {
            return back()->with('error', 'Cache clear error: ' . $e->getMessage());
        }
    })->name('clear-cache');

    // Admin Payment Management
    Route::get('payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/settings', [\App\Http\Controllers\Admin\PaymentController::class, 'updateSettings'])->name('payments.settings');
    Route::post('payments/{payment}/status', [\App\Http\Controllers\Admin\PaymentController::class, 'updateStatus'])->name('payments.status');
    Route::get('payments/{payment}/screenshot', [\App\Http\Controllers\Admin\PaymentController::class, 'downloadScreenshot'])->name('payments.screenshot');
    Route::get('payments/export', [\App\Http\Controllers\Admin\PaymentController::class, 'export'])->name('payments.export');
});

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/rss-feed', [\App\Http\Controllers\RSSFeedController::class, 'index'])->name('rss.feed');

// Public cache clear utility for deployment
Route::get('/clear-cache', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response('<pre style="font-family:sans-serif;background:#f0fdf4;padding:24px;border:1px solid #86efac;border-radius:12px;color:#166534;font-size:14px;"><strong>Cache Cleared Successfully!</strong><br><br>' . htmlspecialchars($output ?: 'Done') . '<br><br><a href="/" style="display:inline-block;padding:8px 16px;background:#16a34a;color:#fff;text-decoration:none;border-radius:6px;font-weight:bold;">&larr; Go to Home</a></pre>');
    } catch (\Throwable $e) {
        return response('<pre style="color:red;padding:20px;">Cache clear error: ' . htmlspecialchars($e->getMessage()) . '</pre>');
    }
});

require __DIR__ . '/auth.php';
require __DIR__ . '/ecosystem.php';

// Asset fallback handler for shared hosting (when docroot is not set to /public)
Route::get('/build/{path}', function ($path) {
    $filePath = public_path('build/' . $path);
    if (!file_exists($filePath)) {
        $filePath = base_path('build/' . $path);
    }
    if (file_exists($filePath) && !is_dir($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimes = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'json'  => 'application/json',
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'ico'   => 'image/x-icon',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf'   => 'font/ttf',
            'eot'   => 'application/vnd.ms-fontobject',
        ];
        $contentType = $mimes[$ext] ?? 'text/plain';

        return response()->file($filePath, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
    abort(404);
})->where('path', '.*');

// Storage fallback handler for shared hosting (when symlink is absent or docroot is root)
Route::get('/storage/{path}', function ($path) {
    if (str_contains($path, '..')) {
        abort(403);
    }

    $cleanPath = ltrim($path, '/');

    // 1. Check in storage/app/public/ (standard upload target)
    $filePath = storage_path('app/public/' . $cleanPath);

    // 2. Check in public/storage/
    if (!file_exists($filePath)) {
        $filePath = public_path('storage/' . $cleanPath);
    }

    // 3. Check in storage/app/
    if (!file_exists($filePath)) {
        $filePath = storage_path('app/' . $cleanPath);
    }

    if (file_exists($filePath) && !is_dir($filePath)) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimes = [
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'png'   => 'image/png',
            'gif'   => 'image/gif',
            'webp'  => 'image/webp',
            'svg'   => 'image/svg+xml',
            'pdf'   => 'application/pdf',
            'doc'   => 'application/msword',
            'docx'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $contentType = $mimes[$ext] ?? (function_exists('mime_content_type') ? mime_content_type($filePath) : 'application/octet-stream');

        return response()->file($filePath, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    abort(404);
})->where('path', '.*');


