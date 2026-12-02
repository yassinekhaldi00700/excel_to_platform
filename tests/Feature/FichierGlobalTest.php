<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Support\Year;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FichierGlobalTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        Year::flush();
        $this->year = AcademicYear::create(['name' => '2025-2026', 'start_year' => 2025, 'is_current' => true]);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function student(array $attrs = [], ?AcademicYear $year = null): Student
    {
        Student::$logging = false;
        $s = new Student(array_merge([
            'matricule' => '9900001', 'nom_prenom' => 'TEST Étudiant', 'ets' => 'FEM', 'filiere' => 'Médecine', 'niveau' => '2A',
            'fs' => 95000, 'frais_inscription' => 5000, 'frais_divers' => 1020, 'frais_complexe' => 2500,
            'tranche_1_total' => 35520, 'tranche_2' => 34000,
        ], $attrs));
        $s->academic_year_id = ($year ?? $this->year)->id;
        $s->recalculate()->save();
        Student::$logging = true;

        return $s;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/situation')->assertRedirect('/login');
    }

    public function test_each_role_lands_on_its_home_page(): void
    {
        $this->actingAs($this->user('admin'))->get('/')->assertRedirect('/dashboard');
        $this->actingAs($this->user('editor'))->get('/')->assertRedirect('/etudiants');
        $this->actingAs($this->user('cashier'))->get('/')->assertRedirect('/paiements');
        $this->actingAs($this->user('viewer'))->get('/')->assertRedirect('/situation');
    }

    public function test_role_permissions(): void
    {
        $s = $this->student();
        $matrix = [
            // url => [admin, editor, cashier, viewer]
            '/dashboard' => [200, 403, 403, 403],
            '/etudiants' => [200, 200, 403, 403],
            "/etudiants/{$s->id}" => [200, 200, 403, 403],
            "/etudiants/{$s->id}/modifier" => [200, 200, 403, 403],
            '/paiements' => [200, 403, 200, 403],
            '/paiements/lot' => [200, 403, 200, 403],
            '/situation?matricule=9900001' => [200, 200, 200, 200],
            '/annees' => [200, 403, 403, 403],
            '/utilisateurs' => [200, 403, 403, 403],
            '/journal' => [200, 403, 403, 403],
        ];
        foreach (['admin', 'editor', 'cashier', 'viewer'] as $i => $role) {
            $u = $this->user($role);
            foreach ($matrix as $url => $codes) {
                $this->actingAs($u)->get($url)->assertStatus($codes[$i]);
            }
        }
    }

    public function test_viewer_sees_statement_by_matricule(): void
    {
        $this->student();
        $this->actingAs($this->user('viewer'))->get('/situation?matricule=9900001')
            ->assertOk()->assertSee('TEST Étudiant')->assertSee('NET EXIGIBLE')->assertSee('RESTE NET');
    }

    public function test_statement_shows_previous_year_side_by_side(): void
    {
        $prev = AcademicYear::create(['name' => '2024-2025', 'start_year' => 2024]);
        $this->student(['fs' => 80000], $prev);
        $this->student();
        $this->actingAs($this->user('viewer'))->get('/situation?matricule=9900001')
            ->assertSee('SITUATION 2024-2025')->assertSee('SITUATION 2025-2026');
    }

    public function test_cashier_payment_updates_encaissement_and_balances(): void
    {
        $s = $this->student();
        $c = $this->user('cashier');
        $this->actingAs($c)->post("/paiements/etudiant/{$s->id}", [
            'type' => 'paiement', 'amount' => 60000, 'mode' => 'Espèces', 'paid_on' => now()->toDateString(),
        ])->assertRedirect();

        $s->refresh();
        $this->assertEquals(60000, (float) $s->encaissement);
        $this->assertEquals(103520 - 60000, (float) $s->solde_global);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment_added', 'subject_id' => $s->id, 'user_id' => $c->id]);

        // cashier can delete own payment the same day
        $p = Payment::first();
        $this->actingAs($c)->delete("/paiements/{$p->id}")->assertRedirect();
        $this->assertEquals(0, (float) $s->fresh()->encaissement);
    }

    public function test_cashier_cannot_refund_nor_delete_others_payments(): void
    {
        $s = $this->student();
        $c = $this->user('cashier');
        $this->actingAs($c)->post("/paiements/etudiant/{$s->id}", ['type' => 'remboursement', 'amount' => 100, 'mode' => 'Espèces', 'paid_on' => now()->toDateString()])
            ->assertSessionHasErrors('type');

        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/paiements/etudiant/{$s->id}", ['type' => 'paiement', 'amount' => 100, 'mode' => 'Espèces', 'paid_on' => now()->toDateString()]);
        $this->actingAs($c)->delete('/paiements/'.Payment::first()->id)->assertForbidden();
    }

    public function test_admin_refund_decreases_encaissement(): void
    {
        $s = $this->student();
        $a = $this->user('admin');
        foreach ([['paiement', 1000], ['remboursement', 300]] as [$type, $amount]) {
            $this->actingAs($a)->post("/paiements/etudiant/{$s->id}", ['type' => $type, 'amount' => $amount, 'mode' => 'Virement', 'paid_on' => now()->toDateString()]);
        }
        $this->assertEquals(700, (float) $s->fresh()->encaissement);
    }

    public function test_batch_payments_preview_and_confirm(): void
    {
        $s = $this->student();
        $c = $this->user('cashier');
        $csv = "Matricule;Montant;Mode;Date\n9900001;1500;ESP;".now()->format('d/m/Y')."\n9999999;200;CHQ;01/10/2025\n";
        $file = UploadedFile::fake()->createWithContent('lot.csv', $csv);

        $res = $this->actingAs($c)->post('/paiements/lot', ['file' => $file]);
        $res->assertOk()->assertSee('1 ligne(s) valide(s)')->assertSee('Matricule introuvable');
        $token = session('payment_batch.token');

        $this->actingAs($c)->post('/paiements/lot/valider', ['token' => $token, 'rows' => [0, 1]])->assertRedirect('/paiements/lot');
        $this->assertEquals(1, Payment::count());
        $this->assertEquals('Espèces', Payment::first()->mode);
        $this->assertEquals(1500, (float) $s->fresh()->encaissement);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment_batch']);
    }

    public function test_closed_year_is_read_only(): void
    {
        $s = $this->student();
        $this->year->update(['is_closed' => true]);
        $a = $this->user('admin');
        $this->actingAs($a)->get("/etudiants/{$s->id}/modifier")->assertForbidden();
        $this->actingAs($a)->post("/paiements/etudiant/{$s->id}", ['type' => 'paiement', 'amount' => 10, 'mode' => 'Espèces', 'paid_on' => now()->toDateString()])->assertForbidden();
    }

    public function test_admin_creates_year_and_sets_it_current(): void
    {
        $a = $this->user('admin');
        $this->actingAs($a)->post('/annees', ['name' => '26/27'])->assertRedirect();
        $y = AcademicYear::where('name', '2026-2027')->firstOrFail();
        $this->assertEquals(2026, $y->start_year);

        $this->actingAs($a)->post("/annees/{$y->id}/courante")->assertRedirect();
        $this->assertTrue($y->fresh()->is_current);
        $this->assertFalse($this->year->fresh()->is_current);
    }

    public function test_same_matricule_allowed_in_two_years_and_labels_follow_year(): void
    {
        $next = AcademicYear::create(['name' => '2026-2027', 'start_year' => 2026]);
        $this->student();
        $this->student([], $next);
        $this->assertEquals(2, Student::where('matricule', '9900001')->count());
        $this->assertEquals('Report 25-26', Student::columns($next)['report_prev']['label']);
        $this->assertEquals('Report 24-25', Student::columns($this->year)['report_prev']['label']);
    }

    public function test_editor_update_recalculates_and_is_logged(): void
    {
        $s = $this->student();
        $e = $this->user('editor');
        $data = collect(Student::editableKeys())->mapWithKeys(fn ($k) => [$k => $s->getRawOriginal($k)])->all();
        $data['fs'] = 90000;

        $this->actingAs($e)->put("/etudiants/{$s->id}", $data)->assertRedirect("/etudiants/{$s->id}");
        $this->assertEquals(98520, (float) $s->fresh()->net_exigible);
        $log = ActivityLog::where('action', 'updated')->where('subject_id', $s->id)->first();
        $this->assertEquals('95000.00', $log->changes['fs']['old']);
    }

    public function test_export_returns_xlsx(): void
    {
        $this->student();
        $res = $this->actingAs($this->user('editor'))->get('/etudiants/export');
        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $u = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed']);
    }
}
