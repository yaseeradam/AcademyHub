<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceMark;
use App\Models\FeeStructure;
use App\Models\ReportCardRemark;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BillingService;
use App\Support\ReportCardService;
use App\Support\TenantSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductionAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_tenant_belongs_to_tenant_scope_isolates_school_records(): void
    {
        $schoolA = Tenant::create(['name' => 'Alpha Academy', 'slug' => 'alpha', 'status' => 'active']);
        $schoolB = Tenant::create(['name' => 'Beta College', 'slug' => 'beta', 'status' => 'active']);

        app()->instance('currentTenant', $schoolA);
        $classA = SchoolClass::create(['tenant_id' => $schoolA->id, 'name' => 'JSS 1', 'level' => 7]);
        Student::create([
            'tenant_id'        => $schoolA->id,
            'admission_number' => 'ALP-001',
            'first_name'       => 'Amina',
            'last_name'        => 'Bello',
            'gender'           => 'Female',
            'class_id'         => $classA->id,
            'status'           => 'Active',
        ]);

        app()->instance('currentTenant', $schoolB);
        $classB = SchoolClass::create(['tenant_id' => $schoolB->id, 'name' => 'JSS 1', 'level' => 7]);
        Student::create([
            'tenant_id'        => $schoolB->id,
            'admission_number' => 'BET-001',
            'first_name'       => 'Chinedu',
            'last_name'        => 'Okafor',
            'gender'           => 'Male',
            'class_id'         => $classB->id,
            'status'           => 'Active',
        ]);

        // Under School A context, only Alpha's student is visible
        app()->instance('currentTenant', $schoolA);
        $visibleToA = Student::query()->pluck('admission_number')->all();
        $this->assertSame(['ALP-001'], $visibleToA);

        // Under School B context, only Beta's student is visible
        app()->instance('currentTenant', $schoolB);
        $visibleToB = Student::query()->pluck('admission_number')->all();
        $this->assertSame(['BET-001'], $visibleToB);
    }

    public function test_report_card_service_excludes_unscored_legacy_allocations_exemptions_and_persists_remarks(): void
    {
        $tenant = Tenant::create(['name' => 'AI Academy Test', 'slug' => 'ai-test', 'status' => 'active']);
        app()->instance('currentTenant', $tenant);

        $teacher = User::create([
            'tenant_id' => $tenant->id,
            'name'      => 'Teacher One',
            'email'     => 'teacher@ai-test.local',
            'password'  => bcrypt('password'),
            'role'      => 'teacher',
        ]);

        $nursery = SchoolClass::create(['tenant_id' => $tenant->id, 'name' => 'Nursery 1', 'level' => 1]);
        $section = Section::create(['tenant_id' => $tenant->id, 'class_id' => $nursery->id, 'name' => 'BLUE']);

        $english = Subject::create(['tenant_id' => $tenant->id, 'name' => 'English', 'code' => 'ENG']);
        $math    = Subject::create(['tenant_id' => $tenant->id, 'name' => 'Math', 'code' => 'MTH']);
        $arabic  = Subject::create(['tenant_id' => $tenant->id, 'name' => 'Arabic', 'code' => 'ARB']);
        $nelson  = Subject::create(['tenant_id' => $tenant->id, 'name' => 'NELSON HANDWRITING', 'code' => 'NLH']);

        // Curriculum has English, Math, Arabic — NELSON HANDWRITING was removed from class_subject
        $nursery->defaultSubjects()->sync([
            $english->id => ['tenant_id' => $tenant->id],
            $math->id    => ['tenant_id' => $tenant->id],
            $arabic->id  => ['tenant_id' => $tenant->id],
        ]);

        // Legacy SubjectAllocation still exists for NELSON HANDWRITING
        SubjectAllocation::create([
            'tenant_id'  => $tenant->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $nelson->id,
            'class_id'   => $nursery->id,
        ]);

        $student = Student::create([
            'tenant_id'        => $tenant->id,
            'admission_number' => 'NUR-001',
            'first_name'       => 'Grace',
            'last_name'        => 'Daniel',
            'gender'           => 'Female',
            'class_id'         => $nursery->id,
            'section_id'       => $section->id,
            'status'           => 'Active',
        ]);

        // Exempt student from Arabic
        DB::table('student_subject_overrides')->insert([
            'tenant_id'  => $tenant->id,
            'student_id' => $student->id,
            'subject_id' => $arabic->id,
            'action'     => 'remove',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Enter scores only for English (90) -> Math is unscored, Arabic is exempted, Nelson is legacy allocation
        Score::create([
            'tenant_id'  => $tenant->id,
            'student_id' => $student->id,
            'subject_id' => $english->id,
            'class_id'   => $nursery->id,
            'term'       => 1,
            'session'    => '2026/2027',
            'ca1'        => 18,
            'ca2'        => 18,
            'exam'       => 54,
            'total'      => 90,
        ]);

        // Pre-save custom principal remark to verify editable remarks override
        ReportCardRemark::create([
            'tenant_id'        => $tenant->id,
            'student_id'       => $student->id,
            'class_id'         => $nursery->id,
            'term'             => 1,
            'session'          => '2026/2027',
            'principal_remark' => 'Custom Principal Remark Verified.',
        ]);

        $payload = app(ReportCardService::class)->build($student, 1, '2026/2027');

        $rowSubjectNames = $payload['rows']->map(fn ($r) => $r['subject']->name)->all();
        $this->assertContains('English', $rowSubjectNames);
        $this->assertContains('Math', $rowSubjectNames);
        $this->assertNotContains('Arabic', $rowSubjectNames, 'Exempted subject must be excluded');
        $this->assertNotContains('NELSON HANDWRITING', $rowSubjectNames, 'Unscored removed curriculum subject must not appear');

        // Average must divide by 1 scored subject (90 / 1 = 90.0), NOT 2 total subjects (45.0)
        $this->assertEquals(90.0, $payload['average']);
        $this->assertSame('Custom Principal Remark Verified.', $payload['principalRemarks']);
    }

    public function test_billing_service_computes_term_ledger_and_past_arrears(): void
    {
        $tenant = Tenant::create(['name' => 'Finance School', 'slug' => 'finance-school', 'status' => 'active']);
        app()->instance('currentTenant', $tenant);

        $session = AcademicSession::create([
            'tenant_id' => $tenant->id,
            'name'      => '2026/2027',
            'is_active' => true,
        ]);
        AcademicTerm::create([
            'tenant_id'           => $tenant->id,
            'academic_session_id' => $session->id,
            'name'                => 'First Term',
            'term_number'         => 1,
            'is_active'           => false,
        ]);
        AcademicTerm::create([
            'tenant_id'           => $tenant->id,
            'academic_session_id' => $session->id,
            'name'                => 'Second Term',
            'term_number'         => 2,
            'is_active'           => true,
        ]);

        $cls = SchoolClass::create(['tenant_id' => $tenant->id, 'name' => 'Primary 3', 'level' => 3]);
        FeeStructure::create([
            'tenant_id'  => $tenant->id,
            'class_id'   => $cls->id,
            'category'   => 'Tuition',
            'term'       => 1,
            'session'    => '2026/2027',
            'amount_due' => 50000,
        ]);
        FeeStructure::create([
            'tenant_id'  => $tenant->id,
            'class_id'   => $cls->id,
            'category'   => 'Tuition',
            'term'       => 2,
            'session'    => '2026/2027',
            'amount_due' => 50000,
        ]);

        $student = Student::create([
            'tenant_id'        => $tenant->id,
            'admission_number' => 'FIN-001',
            'first_name'       => 'Musa',
            'last_name'        => 'Ibrahim',
            'gender'           => 'Male',
            'class_id'         => $cls->id,
            'status'           => 'Active',
        ]);

        // Paid 30,000 in Term 1 -> 20,000 arrears into Term 2
        Transaction::create([
            'tenant_id'      => $tenant->id,
            'student_id'     => $student->id,
            'type'           => 'Income',
            'category'       => 'Tuition',
            'term'           => 1,
            'session'        => '2026/2027',
            'amount_paid'    => 30000,
            'payment_method' => 'Transfer',
            'date'           => '2026-10-05',
            'is_void'        => false,
        ]);

        $ledger = BillingService::getStudentTermLedger($student, '2026/2027', 2, 'Tuition');
        $this->assertEquals(50000.0, (float) $ledger['current_term_due']);
        $this->assertEquals(20000.0, (float) $ledger['past_arrears']);
        $this->assertEquals(70000.0, (float) $ledger['total_balance']);
    }

    public function test_mark_absent_command_respects_per_tenant_holiday_schedule(): void
    {
        $openSchool   = Tenant::create(['name' => 'Open School', 'slug' => 'open-sch', 'status' => 'active']);
        $closedSchool = Tenant::create(['name' => 'Holiday School', 'slug' => 'hol-sch', 'status' => 'active']);

        foreach ([$openSchool, $closedSchool] as $t) {
            app()->instance('currentTenant', $t);
            $sess = AcademicSession::create(['tenant_id' => $t->id, 'name' => '2026/2027', 'is_active' => true]);
            AcademicTerm::create([
                'tenant_id'           => $t->id,
                'academic_session_id' => $sess->id,
                'name'                => 'First Term',
                'term_number'         => 1,
                'starts_on'           => '2026-09-01',
                'ends_on'             => '2026-12-20',
                'is_active'           => true,
            ]);
            $cls = SchoolClass::create(['tenant_id' => $t->id, 'name' => 'Primary 1', 'level' => 1]);
            $sec = Section::create(['tenant_id' => $t->id, 'class_id' => $cls->id, 'name' => 'A']);
            Student::create([
                'tenant_id'        => $t->id,
                'admission_number' => "STU-{$t->id}",
                'first_name'       => 'Learner',
                'last_name'        => (string) $t->id,
                'gender'           => 'Male',
                'class_id'         => $cls->id,
                'section_id'       => $sec->id,
                'status'           => 'Active',
            ]);
        }

        // Put closedSchool on scheduled holiday for Wednesday 2026-11-11
        TenantSettings::updateForTenant([
            'school_holidays' => [
                ['id' => 'h1', 'title' => 'Mid-Term Break', 'start_date' => '2026-11-10', 'end_date' => '2026-11-12'],
            ],
        ], $closedSchool->id);

        $this->artisan('attendance:mark-absent', ['--date' => '2026-11-11'])->assertExitCode(0);

        $this->assertSame(1, AttendanceMark::withoutGlobalScopes()->where('tenant_id', $openSchool->id)->count());
        $this->assertSame(0, AttendanceMark::withoutGlobalScopes()->where('tenant_id', $closedSchool->id)->count());
    }

    public function test_self_service_school_registration_provisions_isolated_trial_tenant(): void
    {
        if (app()->bound('currentTenant')) {
            app()->forgetInstance('currentTenant');
        }

        $response = $this->post('/register-school', [
            'school_name'           => 'Sunrise Model Academy',
            'slug'                  => 'sunrise-model',
            'admin_name'            => 'Hajiya Zainab',
            'admin_email'           => 'admin@sunrisemodel.ng',
            'contact_phone'         => '08031234567',
            'password'              => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertStatus(302);
        $tenant = Tenant::where('slug', 'sunrise-model')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('trial', $tenant->plan);
        $this->assertNotNull($tenant->expires_at);

        $admin = User::withoutGlobalScopes()->where('email', 'admin@sunrisemodel.ng')->first();
        $this->assertNotNull($admin);
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertSame('admin', $admin->role);
    }
}
