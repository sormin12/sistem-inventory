<?php

namespace App\Services;

use App\Models\AppSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Generate a unique sequential document number using the configured AppSetting template.
     */
    public function generate(
        string $settingKey,
        string $defaultTemplate,
        string $table,
        Carbon|string|null $date = null
    ): string {
        $carbonDate = $date instanceof Carbon
            ? $date->copy()
            : ($date ? Carbon::parse($date) : now('Asia/Jakarta'));

        $template = (string) AppSetting::getValue($settingKey, $defaultTemplate);
        if ($template === '') {
            $template = $defaultTemplate;
        }

        $prefixWithTokens = str_replace(
            ['{YYYY}', '{MM}', '{DD}'],
            [$carbonDate->format('Y'), $carbonDate->format('m'), $carbonDate->format('d')],
            $template
        );

        $basePrefix = str_replace('{SEQ}', '', $prefixWithTokens);
        $likeOperator = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $latestNumber = DB::table($table)
            ->where('document_number', $likeOperator, $basePrefix.'%')
            ->orderByDesc('id')
            ->value('document_number');

        $nextSequence = 1;
        if (is_string($latestNumber) && preg_match('/(\d+)$/', $latestNumber, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $seqPadded = str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $candidate = str_contains($prefixWithTokens, '{SEQ}')
                ? str_replace('{SEQ}', $seqPadded, $prefixWithTokens)
                : $prefixWithTokens.$seqPadded;

            $exists = DB::table($table)->where('document_number', $candidate)->exists();
            if (! $exists) {
                return $candidate;
            }

            $nextSequence++;
        } while (true);
    }
}
