<?php

namespace Tests\Unit\Services;

use App\Services\StudentAuditService;
use Database\Factories\LegacyStudentFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentAuditServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_returns_last_user_who_edited_student(): void
    {
        $student = LegacyStudentFactory::new()->create();

        DB::table('ieducar_audit')->insert([
            'schema' => 'pmieducar',
            'table' => 'aluno',
            'context' => json_encode(['user_name' => 'Maria da Silva']),
            'before' => json_encode(['cod_aluno' => $student->getKey()]),
            'after' => json_encode(['cod_aluno' => $student->getKey()]),
            'date' => '2026-12-01 14:35:00',
        ]);

        $lastEdit = (new StudentAuditService)->lastEdit($student->getKey());

        $this->assertSame('Maria da Silva', $lastEdit['user_name']);
        $this->assertSame('01/12/2026 14:35:00', $lastEdit['date']->format('d/m/Y H:i:s'));
    }
}
