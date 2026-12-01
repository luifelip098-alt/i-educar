<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StudentAuditService
{
    /**
     * @return array{user_name: string, date: Carbon}|null
     */
    public function lastEdit(int $studentId): ?array
    {
        $audit = DB::table('ieducar_audit')
            ->where('schema', 'pmieducar')
            ->where('table', 'aluno')
            ->whereNotNull('before')
            ->whereNotNull('after')
            ->whereRaw('"after"->>\'cod_aluno\' = ?', [(string) $studentId])
            ->orderByDesc('date')
            ->first(['context', 'date']);

        if (!$audit) {
            return null;
        }

        $context = is_string($audit->context)
            ? json_decode($audit->context, true)
            : (array) $audit->context;

        return [
            'user_name' => $context['user_name'] ?? 'Usuário não identificado',
            'date' => Carbon::parse($audit->date),
        ];
    }
}
