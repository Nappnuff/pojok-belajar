<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ChatLog;
use App\Models\Chunk;
use App\Models\Module;
use App\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $attempts = QuizAttempt::latest()->limit(1000)->get();

        $levels = ['Belum paham' => 0, 'Mulai paham' => 0, 'Paham' => 0, 'Sangat paham' => 0];
        foreach ($attempts as $a) {
            $label = $a->pct >= 90 ? 'Sangat paham' : ($a->pct >= 70 ? 'Paham' : ($a->pct >= 40 ? 'Mulai paham' : 'Belum paham'));
            $levels[$label]++;
        }

        $weakConcepts = $attempts->flatMap(fn ($a) => $a->weak ?? [])->countBy()->sortDesc()->take(8);

        $topics = $attempts->groupBy('topic')
            ->map(fn ($group, $topic) => ['topic' => $topic, 'n' => $group->count(), 'avg' => (int) round($group->avg('pct'))])
            ->sortByDesc('n')->take(8)->values();

        $students = $attempts->groupBy('device_id')
            ->map(fn ($group, $device) => [
                'code' => $device ? strtoupper(substr((string) $device, -4)) : '----',
                'n' => $group->count(),
                'avg' => (int) round($group->avg('pct')),
                'last' => $group->first()->created_at,
            ])
            ->sortByDesc('last')->take(10)->values();

        $deviceCount = ChatLog::query()->distinct()->pluck('device_id')
            ->merge(QuizAttempt::query()->distinct()->pluck('device_id'))
            ->filter()->unique()->count();

        $rated = ChatLog::whereNotNull('rating')->count();
        $helpful = ChatLog::where('rating', 1)->count();

        return view('teacher.dashboard', [
            'stats' => [
                'modules' => Module::where('approved', true)->count(),
                'modulesAll' => Module::count(),
                'chunks' => Chunk::count(),
                'questions' => ChatLog::count(),
                'grounded' => ChatLog::where('grounded', true)->count(),
                'students' => $deviceCount,
                'attempts' => $attempts->count(),
                'avg' => $attempts->count() ? (int) round($attempts->avg('pct')) : null,
                'helpfulPct' => $rated ? (int) round($helpful / $rated * 100) : null,
                'rated' => $rated,
            ],
            'levels' => $levels,
            'weakConcepts' => $weakConcepts,
            'topics' => $topics,
            'students' => $students,
            'logs' => ChatLog::latest()->limit(30)->get(),
            'gaps' => ChatLog::where('grounded', false)->latest()->limit(8)->get(),
        ]);
    }

    /** Verifikasi guru terhadap jawaban AI. */
    public function review(Request $request, ChatLog $log): RedirectResponse
    {
        $data = $request->validate(['review' => ['nullable', 'in:benar,perlu_diperbaiki']]);

        $log->update(['teacher_review' => $data['review'] ?? null]);

        return back();
    }
}
