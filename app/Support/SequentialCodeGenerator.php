<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

final class SequentialCodeGenerator
{
    /**
     * Generate the next sequential yearly code (e.g. PAT-2026-00003) safely under row locks.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function nextYearlyCode(string $modelClass, string $column, string $tag, int $padLength = 5): string
    {
        $year = now()->format('Y');
        $prefix = "{$tag}-{$year}-";

        $latest = $modelClass::query()
            ->where($column, 'like', "{$prefix}%")
            ->orderByRaw("LENGTH({$column}) DESC")
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        $candidate = $prefix.str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);

        while ($modelClass::query()->where($column, $candidate)->lockForUpdate()->exists()) {
            $nextNumber++;
            $candidate = $prefix.str_pad((string) $nextNumber, $padLength, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
