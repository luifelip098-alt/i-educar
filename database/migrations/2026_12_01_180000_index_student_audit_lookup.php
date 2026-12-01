<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE INDEX ieducar_audit_student_last_edit_idx
                ON public.ieducar_audit (("after"->>'cod_aluno'), "date" DESC)
             WHERE "schema" = 'pmieducar'
               AND "table" = 'aluno'
               AND "before" IS NOT NULL
               AND "after" IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS public.ieducar_audit_student_last_edit_idx');
    }
};
