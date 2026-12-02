<?php

namespace Tests\Unit\Services;

use App\Models\LegacyUserType;
use App\Models\RegistrationStatus;
use App\Services\StudentSchoolAccessService;
use Database\Factories\LegacyRegistrationFactory;
use Database\Factories\LegacySchoolFactory;
use Database\Factories\LegacyStudentFactory;
use Database\Factories\LegacyUserFactory;
use Database\Factories\LegacyUserTypeFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentSchoolAccessServiceTest extends TestCase
{
    use DatabaseTransactions;

    private StudentSchoolAccessService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StudentSchoolAccessService;
    }

    public function test_student_without_ongoing_registration_can_be_edited_and_enrolled(): void
    {
        $user = LegacyUserFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        $this->assertTrue($this->service->canEdit($user, $student));
        $this->assertTrue($this->service->canCreateRegistration($student));
    }

    public function test_user_from_registration_school_can_edit_ongoing_student(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->create([
            'ref_cod_tipo_usuario' => LegacyUserTypeFactory::new()->create([
                'nivel' => LegacyUserType::LEVEL_SCHOOLING,
            ]),
        ]);
        $school = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        $user->schools()->attach($school);
        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $school,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
        $this->assertFalse($this->service->canCreateRegistration($student));
    }

    public function test_user_from_another_school_cannot_edit_ongoing_student(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->create([
            'ref_cod_tipo_usuario' => LegacyUserTypeFactory::new()->create([
                'nivel' => LegacyUserType::LEVEL_SCHOOLING,
            ]),
        ]);
        $userSchool = LegacySchoolFactory::new()->create();
        $registrationSchool = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        $user->schools()->attach($userSchool);
        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $registrationSchool,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertFalse($this->service->canEdit($user, $student));
        $this->assertFalse($this->service->canCreateRegistration($student));
    }

    public function test_school_level_user_can_edit_student_from_another_school_when_restriction_is_disabled(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', false);

        $user = LegacyUserFactory::new()->create([
            'ref_cod_tipo_usuario' => LegacyUserTypeFactory::new()->create([
                'nivel' => LegacyUserType::LEVEL_SCHOOLING,
            ]),
        ]);
        $registrationSchool = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $registrationSchool,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
    }

    public function test_admin_can_edit_ongoing_student_from_any_school(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->admin()->create();
        $school = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $school,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
    }

    public function test_institutional_user_can_edit_ongoing_student_from_any_school(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->institutional()->create();
        $school = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $school,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
    }

    public function test_admin_can_edit_ongoing_student_when_school_level_restriction_is_enabled(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->admin()->create();
        $school = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $school,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::ONGOING,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
    }

    public function test_finished_registration_does_not_restrict_school_level_user(): void
    {
        config()->set('legacy.app.alunos.restringir_edicao_nivel_escola', true);

        $user = LegacyUserFactory::new()->create([
            'ref_cod_tipo_usuario' => LegacyUserTypeFactory::new()->create([
                'nivel' => LegacyUserType::LEVEL_SCHOOLING,
            ]),
        ]);
        $userSchool = LegacySchoolFactory::new()->create();
        $registrationSchool = LegacySchoolFactory::new()->create();
        $student = LegacyStudentFactory::new()->create();

        $user->schools()->attach($userSchool);

        LegacyRegistrationFactory::new()->create([
            'ref_cod_aluno' => $student,
            'ref_ref_cod_escola' => $registrationSchool,
            'ativo' => 1,
            'aprovado' => RegistrationStatus::APPROVED,
        ]);

        $this->assertTrue($this->service->canEdit($user, $student));
        $this->assertTrue($this->service->canCreateRegistration($student));
    }
}
