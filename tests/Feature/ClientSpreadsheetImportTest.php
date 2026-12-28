<?php

namespace Tests\Feature;

use App\Models\CommercialClientSubmission;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ClientSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_COLUMNS = ['Nom', 'Email', 'Téléphone', 'Adresse', 'Ville'];

    private const COMMERCIAL_COLUMNS = [
        'Nom', 'Prénoms', 'Email', 'Téléphone', 'Ville', 'Adresse',
        'Type de véhicule', 'Marque', 'Modèle', 'Immatriculation', 'Année', 'Numéro de châssis',
    ];

    private array $uploadedPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->uploadedPaths as $path) {
            unlink($path);
        }

        parent::tearDown();
    }

    public function test_admin_imports_both_csv_delimiters_and_existing_excel_formats(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach ([['csv', ';'], ['csv', ','], ['xlsx', null], ['xls', null]] as $index => [$format, $delimiter]) {
            $email = "client{$index}@example.test";
            $this->post(route('admin.clients.import'), [
                'file' => $this->upload([self::ADMIN_COLUMNS, ['Awa Test', $email, '019712000'.$index, 'Zongo', 'Cotonou']], $format, $delimiter),
            ])->assertRedirect(route('admin.clients.index'))->assertSessionHas('success')->assertSessionHasNoErrors();

            $client = User::where('email', $email)->sole();
            $this->assertSame('019712000'.$index, $client->phone);
            $this->assertFalse($client->hasVerifiedEmail());
            $this->assertDatabaseHas('clients', ['user_id' => $client->id, 'ville' => 'Cotonou']);
            Notification::assertSentToTimes($client, ResetPassword::class, 1);
        }
    }

    public function test_admin_import_accepts_multiple_clients_without_email(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.clients.import'), [
            'file' => $this->upload([self::ADMIN_COLUMNS, ['Awa Test', '', '0197120001'], ['Sika Test', '', '0197120002']], 'xlsx'),
        ])->assertSessionHas('success');
        $this->assertSame(2, User::whereNull('email')->count());
        Notification::assertNothingSent();
    }

    public function test_admin_import_sends_no_invitations_for_a_file_with_an_invalid_or_duplicate_line(): void
    {
        config(['mail.default' => 'array', 'mail.contact_mailer' => null]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $email = 'import-annule@example.test';
        $transport = Mail::mailer('array')->getSymfonyTransport();

        foreach (['adresse-invalide', 'IMPORT-ANNULE@example.test'] as $badEmail) {
            $this->post(route('admin.clients.import'), [
                'file' => $this->upload([
                    self::ADMIN_COLUMNS,
                    ['Valide Test', $email, '0197010001'],
                    ['Incorrect Test', $badEmail, '0197010002'],
                ]),
            ])->assertRedirect(route('admin.clients.index'))->assertSessionHas('error');

            $this->assertDatabaseMissing('users', ['email' => $email]);
            $this->assertCount(0, $transport->messages());
        }
    }

    public function test_admin_import_keeps_accented_names_and_columns_in_windows_excel_csv(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $file = $this->upload([
            self::ADMIN_COLUMNS,
            ['Élodie Test', 'elodie@example.test', '0197120099', 'Rue de l’Église', 'Cotonou'],
        ], 'csv', ';');
        $contents = file_get_contents($file->getPathname());
        file_put_contents($file->getPathname(), mb_convert_encoding($contents, 'Windows-1252', 'UTF-8'));

        $this->post(route('admin.clients.import'), ['file' => $file])
            ->assertRedirect(route('admin.clients.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['name' => 'Élodie Test', 'email' => 'elodie@example.test', 'phone' => '0197120099']);
    }

    public function test_commercial_previews_rows_then_submits_only_valid_dossiers_for_admin_approval(): void
    {
        Notification::fake();
        $commercial = User::factory()->create(['role' => 'commercial']);
        $other = User::factory()->create(['role' => 'commercial']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($commercial)->get(route('commercial.clients.index'))->assertOk()
            ->assertSee(route('commercial.clients.import.create'));
        $this->get(route('commercial.clients.import.template'))->assertOk()
            ->assertDownload('modele_import_commercial.xlsx');

        $preview = $this->post(route('commercial.clients.import.preview'), [
            'file' => $this->upload([
                self::COMMERCIAL_COLUMNS,
                ['Awa', 'Cliente', 'AWA-IMPORT@example.test', '0197120001', 'Cotonou', 'Zongo', 'Moto', 'Honda', 'Wave', 'BJ-0091', 2024, 'VIN-91'],
                ['Client', 'Invalide', 'email-invalide', '0197120002', '', '', 'avion', 'Honda', 'Wave', 'BJ-0092'],
                ['Client', 'Doublon', 'awa-import@example.test', '0197120003', '', '', 'Voiture', 'Toyota', 'Corolla', 'BJ-0093'],
                ['Client', 'Sans e-mail', '', '0197120004', '', '', 'Tricycle', 'Bajaj', 'RE', 'BJ-0094'],
            ]),
        ])->assertOk()->assertViewIs('commercial.import-clients')
            ->assertSeeText('Awa Cliente')->assertSeeText('Client Invalide')->assertSeeText('Client Doublon');

        $lines = collect($preview->viewData('rows'))->keyBy('number');
        $this->assertSame([], $lines[2]['errors']);
        $this->assertArrayHasKey('email', $lines[3]['errors']);
        $this->assertArrayHasKey('type_vehicule', $lines[3]['errors']);
        $this->assertArrayHasKey('email', $lines[4]['errors']);
        $this->assertSame([], $lines[5]['errors']);
        $this->assertDatabaseCount('commercial_client_submissions', 0);
        $this->assertDatabaseCount('vehicles', 0);
        Notification::assertNothingSent();

        $token = $preview->viewData('token');
        $this->actingAs($other)->post(route('commercial.clients.import.confirm'), ['token' => $token])
            ->assertSessionHasErrors('token');
        $this->actingAs($commercial)->post(route('commercial.clients.import.confirm'), [
            'token' => $token, 'commercial_id' => $other->id, 'email' => 'injection@example.test',
        ])->assertRedirect(route('commercial.submissions.index', ['status' => 'pending']))->assertSessionHas('success');
        $this->post(route('commercial.clients.import.confirm'), ['token' => $token])->assertSessionHasErrors('token');

        $this->assertDatabaseCount('commercial_client_submissions', 2);
        $submission = CommercialClientSubmission::where('email', 'awa-import@example.test')->sole();
        $this->assertSame($commercial->id, $submission->commercial_id);
        $this->assertNull($submission->approved_at);
        $this->assertDatabaseHas('commercial_client_submissions', ['phone' => '0197120004', 'email' => null]);
        $this->assertDatabaseMissing('users', ['email' => $submission->email]);
        $this->assertDatabaseCount('vehicles', 0);
        Notification::assertNothingSent();

        $approval = route('admin.commercials.submissions.approve', $submission);
        $this->post($approval, ['email' => $submission->email])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.commercials.submissions.index'))->assertOk()->assertSeeText('Awa Cliente');
        $this->post($approval, ['email' => $submission->email])->assertRedirect()->assertSessionHas('success');

        $client = User::where('email', $submission->email)->sole();
        $this->assertSame('client', $client->role);
        $this->assertDatabaseHas('vehicles', ['user_id' => $client->id, 'type_vehicule' => 'moto', 'immatriculation' => 'BJ-0091']);
        $this->assertDatabaseHas('commercial_attributions', ['client_id' => $client->id, 'commercial_id' => $commercial->id, 'source' => 'direct']);
        Notification::assertSentToTimes($client, ResetPassword::class, 1);
    }

    public function test_commercial_import_rechecks_conflicts_after_preview_without_partially_submitting(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'commercial']));
        $preview = $this->post(route('commercial.clients.import.preview'), [
            'file' => $this->upload([
                self::COMMERCIAL_COLUMNS,
                ['Awa', 'Cliente', 'premier@example.test', '0197120001', '', '', 'Moto', 'Honda', 'Wave', 'BJ-0091'],
                ['Paul', 'Nouveau', 'second@example.test', '0197120002', '', '', 'Tricycle', 'Bajaj', 'RE', 'BJ-0092'],
            ]),
        ])->assertOk();
        User::factory()->create(['email' => 'second@example.test']);

        $this->post(route('commercial.clients.import.confirm'), ['token' => $preview->viewData('token')])
            ->assertRedirect(route('commercial.clients.import.create'))->assertSessionHasErrors('token');
        $this->assertDatabaseCount('commercial_client_submissions', 0);
        $this->assertDatabaseCount('commercial_attributions', 0);
    }

    public function test_commercial_preview_renders_more_than_eight_rows_with_labelled_pagination(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'commercial']));
        $rows = array_map(
            fn (int $number) => ['Awa', 'Cliente', "test{$number}@example.test", sprintf('01971200%02d', $number),
                '', '', 'Moto', 'Honda', 'Wave', 'BJ-'.sprintf('%04d', $number)],
            range(1, 9),
        );

        $this->post(route('commercial.clients.import.preview'), [
            'file' => $this->upload([self::COMMERCIAL_COLUMNS, ...$rows]),
        ])->assertOk()->assertSee('aria-label="Pages de l’aperçu"', false)->assertSeeText('Soumettre 9 dossiers');
    }

    public function test_commercial_import_is_restricted_to_eligible_sales_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $commercial = User::factory()->create(['role' => 'commercial']);
        $this->actingAs($admin)->getJson(route('commercial.clients.import.create'))->assertForbidden();
        $this->actingAs($commercial)->withHeader('Accept', 'application/json')->post(route('admin.clients.import'), [
            'file' => $this->upload([self::ADMIN_COLUMNS, ['Awa', 'awa@example.test']]),
        ])->assertForbidden();
        $this->flushHeaders();
        $this->post(route('commercial.clients.import.preview'), [
            'file' => $this->upload([self::ADMIN_COLUMNS, ['Awa', 'awa@example.test']], 'csv', ';'),
        ])->assertSessionHasErrors('file');
        $this->post(route('commercial.clients.import.preview'), [
            'file' => $this->upload([self::ADMIN_COLUMNS, ['Awa', 'awa@example.test']]),
        ])->assertSessionHasErrors('file');
    }

    private function upload(array $rows, string $format = 'xlsx', ?string $delimiter = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'autosur-client-import-');
        $this->uploadedPaths[] = $path;
        if ($format === 'csv') {
            $handle = fopen($path, 'w');
            foreach ($rows as $row) {
                fputcsv($handle, $row, $delimiter, '"', '');
            }
            fclose($handle);
        } else {
            $sheet = new Spreadsheet;
            $sheet->getActiveSheet()->fromArray($rows);
            ($format === 'xls' ? new Xls($sheet) : new Xlsx($sheet))->save($path);
        }

        return new UploadedFile($path, 'clients.'.$format, null, null, true);
    }
}
