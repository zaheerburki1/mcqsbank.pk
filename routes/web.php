<?php

use App\Actions\Tests\SubmitTestAttempt;
use App\Http\Controllers\Admin\McqController as AdminMcqController;
use App\Http\Controllers\Admin\McqTransferController;
use App\Http\Controllers\Admin\PracticeTestController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\McqPageController;
use App\Livewire\PublicSite\DailyQuizPage;
use App\Livewire\PublicSite\ExaminationIndex;
use App\Livewire\PublicSite\ExaminationShow;
use App\Livewire\PublicSite\FieldShow;
use App\Livewire\PublicSite\HomePage;
use App\Livewire\PublicSite\McqCatalog;
use App\Livewire\PublicSite\SubjectIndex;
use App\Livewire\PublicSite\SubjectShow;
use App\Livewire\PublicSite\TestAttemptPage;
use App\Livewire\PublicSite\TestCatalog;
use App\Livewire\PublicSite\TestShow;
use App\Livewire\PublicSite\TopicShow;
use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\PracticeTest;
use App\Models\Subject;
use App\Models\TestAttempt;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::livewire('/', HomePage::class)->name('home');
Route::livewire('/mcqs', McqCatalog::class)->name('mcqs.index');
Route::get('/mcqs/{mcq:slug}', [McqPageController::class, 'show'])->name('mcqs.show');
Route::livewire('/subjects', SubjectIndex::class)->name('subjects.index');
Route::livewire('/fields/{field:slug}', FieldShow::class)->name('fields.show');
Route::livewire('/subjects/{subject:slug}/units/{topic:slug}', TopicShow::class)->scopeBindings()->name('units.show');
Route::livewire('/subjects/{subject:slug}', SubjectShow::class)->name('subjects.show');
Route::livewire('/exams', ExaminationIndex::class)->name('exams.index');
Route::livewire('/exams/{examination:slug}', ExaminationShow::class)->name('exams.show');
Route::livewire('/tests', TestCatalog::class)->name('tests.index');
Route::livewire('/tests/{practiceTest:slug}', TestShow::class)->name('tests.show');
Route::livewire('/tests/{practiceTest:slug}/attempt', TestAttemptPage::class)->middleware(['auth', 'verified'])->name('tests.attempt');
Route::get('/tests/results/{attempt}', function (TestAttempt $attempt) {
    abort_unless($attempt->user_id === request()->user()->id, 403);
    if ($attempt->status === 'in_progress' && $attempt->expires_at?->isPast()) {
        app(SubmitTestAttempt::class)->handle($attempt, request()->user(), true);
    }

    abort_if($attempt->status === 'in_progress', 404);

    return view('student.test-result', ['attempt' => $attempt->load(['practiceTest', 'questions.options', 'questions.answer.selectedOption', 'questions.mcq.topic'])]);
})->middleware(['auth', 'verified'])->name('tests.result');
Route::livewire('/daily-quiz', DailyQuizPage::class)->name('daily-quiz');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [AuthController::class, 'verificationNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:6,1')->name('verification.send');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/profile', fn (Request $request) => view('student.profile', ['user' => $request->user()]))->name('student.profile');
    Route::patch('/profile', function (Request $request) {
        $request->user()->update($request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'education_level' => ['nullable', 'string', 'max:120'],
            'institution' => ['nullable', 'string', 'max:180'],
        ]));

        return back()->with('status', 'Profile updated.');
    })->name('student.profile.update');
    Route::get('/favorites', function (Request $request) {
        return view('student.favorites', ['mcqs' => $request->user()->favoriteMcqs()->with(['subject', 'topic', 'options:id,mcq_id,label,text,position'])->published()->latest()->paginate(12)]);
    })->name('student.favorites');
    Route::delete('/favorites/{mcq}', function (Request $request, Mcq $mcq) {
        $request->user()->favoriteMcqs()->detach($mcq->id);

        return back()->with('status', 'Question removed from saved MCQs.');
    })->name('student.favorites.destroy');
    Route::get('/dashboard', function (Request $request) {
        abort_if($request->user()->isAdmin(), 403);
        $attempts = $request->user()->testAttempts()->with('practiceTest')->whereIn('status', ['submitted', 'expired'])->latest('submitted_at')->take(10)->get();
        $totalAnswered = $attempts->sum(fn (TestAttempt $attempt): int => $attempt->correct_count + $attempt->incorrect_count);
        $accuracy = $totalAnswered ? (int) round($attempts->sum('correct_count') / $totalAnswered * 100) : 0;

        return view('student.dashboard', ['attempts' => $attempts, 'favoritesCount' => $request->user()->favoriteMcqs()->count(), 'accuracy' => $accuracy]);
    })->name('student.dashboard');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::get('/', function () {
            return view('admin.dashboard', [
                'mcqCount' => Mcq::count(),
                'publishedCount' => Mcq::published()->count(),
                'studentCount' => User::where('role', 'student')->count(),
                'testCount' => PracticeTest::count(),
                'recentAttempts' => TestAttempt::with(['user', 'practiceTest'])->latest()->take(8)->get(),
            ]);
        })->name('dashboard');
        Route::get('/taxonomy/{type?}', [TaxonomyController::class, 'index'])->where('type', 'fields|subjects|units')->name('taxonomy.index');
        Route::post('/taxonomy/{type}', [TaxonomyController::class, 'store'])->where('type', 'fields|subjects|units')->name('taxonomy.store');
        Route::put('/taxonomy/{type}/{id}', [TaxonomyController::class, 'update'])->where('type', 'fields|subjects|units')->name('taxonomy.update');
        Route::delete('/taxonomy/{type}/{id}', [TaxonomyController::class, 'destroy'])->where('type', 'fields|subjects|units')->name('taxonomy.destroy');
        Route::get('/taxonomy-data/{type}/{parent}', [TaxonomyController::class, 'options'])->where('type', 'subjects|units')->name('taxonomy.options');
        Route::post('/mcqs/import', [McqTransferController::class, 'import'])->name('mcqs.import');
        Route::get('/mcqs/export', [McqTransferController::class, 'export'])->name('mcqs.export');
        Route::get('/mcqs/import-template', [McqTransferController::class, 'template'])->name('mcqs.template');
        Route::post('/mcqs/taxonomy/fields', [AdminMcqController::class, 'storeField'])->name('mcqs.taxonomy.fields');
        Route::post('/mcqs/taxonomy/subjects', [AdminMcqController::class, 'storeSubject'])->name('mcqs.taxonomy.subjects');
        Route::post('/mcqs/taxonomy/units', [AdminMcqController::class, 'storeTopic'])->name('mcqs.taxonomy.units');
        Route::resource('mcqs', AdminMcqController::class)->except(['show']);
        Route::resource('tests', PracticeTestController::class)->except(['show'])->names('tests');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
    });
});

Route::get('/sitemap.xml', function () {
    return response()->stream(function (): void {
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $writeUrl = static function (string $url): void {
            echo '<url><loc>'.htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc></url>';
        };

        foreach ([route('home'), route('mcqs.index'), route('subjects.index'), route('exams.index'), route('tests.index')] as $url) {
            $writeUrl($url);
        }
        foreach (Field::query()->orderBy('slug')->cursor(['slug']) as $field) {
            $writeUrl(route('fields.show', $field->slug));
        }
        foreach (Subject::query()->orderBy('slug')->cursor(['slug']) as $subject) {
            $writeUrl(route('subjects.show', $subject->slug));
        }
        foreach (Topic::query()->with('subject:id,slug')->orderBy('id')->lazy() as $topic) {
            $writeUrl(route('units.show', [$topic->subject->slug, $topic->slug]));
        }
        foreach (Examination::query()->orderBy('slug')->cursor(['slug']) as $exam) {
            $writeUrl(route('exams.show', $exam->slug));
        }
        foreach (PracticeTest::published()->orderBy('slug')->cursor(['slug']) as $test) {
            $writeUrl(route('tests.show', $test->slug));
        }
        foreach (Mcq::published()->orderBy('id')->cursor(['slug']) as $mcq) {
            $writeUrl(route('mcqs.show', $mcq->slug));
        }

        echo '</urlset>';
    }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']))->name('robots');
