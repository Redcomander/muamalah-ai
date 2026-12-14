<?php

namespace App\Modules\Assessment;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class StarterDiagnosticController
{
    private const QUESTION_KEY = 'starter-akad-v1';

    private const OPTIONS = [
        'A' => 'Tujuan dan ketentuan transaksi',
        'B' => 'Warna kemasan',
        'C' => 'Jumlah pengikut penjual',
    ];

    public function show(Request $request): JsonResponse
    {
        $passed = DiagnosticAttempt::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('question_key', self::QUESTION_KEY)
            ->where('correct', true)
            ->exists();

        return response()->json(['data' => [
            'question' => [
                'key' => self::QUESTION_KEY,
                'prompt' => 'Apa yang perlu diperjelas sebelum menyepakati transaksi?',
                'choices' => self::OPTIONS,
            ],
            'passed' => $passed,
            'recommendation' => $passed ? 'dasar-akad' : null,
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $submission = $request->validate([
            'submissionId' => ['required', 'uuid'],
            'questionKey' => ['required', Rule::in([self::QUESTION_KEY])],
            'option' => ['required', Rule::in(array_keys(self::OPTIONS))],
        ]);

        $attempt = DiagnosticAttempt::query()->firstOrCreate([
            'user_id' => $request->user()->getAuthIdentifier(),
            'submission_id' => strtolower($submission['submissionId']),
        ], [
            'question_key' => $submission['questionKey'],
            'option' => $submission['option'],
            'correct' => $submission['option'] === 'A',
        ]);

        if ($attempt->question_key !== $submission['questionKey'] || $attempt->option !== $submission['option']) {
            return response()->json(['message' => 'Pengiriman ini sudah digunakan untuk jawaban lain.'], 409);
        }

        return response()->json(['data' => [
            'correct' => $attempt->correct,
            'explanation' => 'Dengan tujuan dan ketentuan yang jelas, kedua pihak tahu apa yang disepakati.',
        ]], $attempt->wasRecentlyCreated ? 201 : 200);
    }
}
