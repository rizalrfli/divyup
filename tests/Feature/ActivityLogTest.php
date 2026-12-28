<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\LogAction;
use App\Enums\Role;
use App\Enums\Stage;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
    }

    public function test_login_and_logout_are_logged(): void
    {
        $user = User::factory()->create(['role' => Role::Klien->value, 'password' => 'rahasia-123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-123'])->assertRedirect('/portal');
        $this->assertLogged(LogAction::Login, $user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertLogged(LogAction::Logout, $user);
    }

    public function test_failed_login_is_not_logged_as_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'salah']);

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_project_setup_is_logged(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create(['role' => Role::Klien->value]);
        $data = [
            'name' => 'Proyek Log',
            'client_id' => $client->id,
            'start_date' => '2026-05-01',
            'due_date' => '2026-05-31',
        ];

        $this->actingAs($admin)->post('/admin/projects', $data)->assertRedirect();
        $project = Project::where('name', 'Proyek Log')->firstOrFail();
        $this->assertLogged(LogAction::ProjectCreated, $admin, $project);

        $this->patch("/admin/projects/{$project->id}", $data)->assertRedirect();
        $this->assertDatabaseMissing('activity_logs', ['action' => LogAction::ProjectUpdated->value]);

        $this->patch("/admin/projects/{$project->id}", ['name' => 'Proyek Baru', 'due_date' => '2026-06-15'] + $data);
        $this->assertDatabaseHas('activity_logs', [
            'action' => LogAction::ProjectUpdated->value,
            'project_id' => $project->id,
            'detail' => 'Yang diubah: nama proyek, tanggal target',
        ]);
    }

    public function test_user_setup_is_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'Akun Log',
            'email' => 'akun-log@divyup.test',
            'role' => Role::Tim->value,
            'password' => 'rahasia-123',
        ])->assertSessionHasNoErrors();
        $this->assertLogged(LogAction::UserCreated, $admin);

        $user = User::where('email', 'akun-log@divyup.test')->firstOrFail();
        $this->patch("/admin/pengguna/{$user->id}/status");
        $this->assertLogged(LogAction::UserDeactivated, $admin);
        $this->patch("/admin/pengguna/{$user->id}/status");
        $this->assertLogged(LogAction::UserActivated, $admin);
    }

    public function test_asset_upload_and_resubmit_are_logged(): void
    {
        $project = $this->project();

        $this->actingAs($project->team)->post("/tim/projects/{$project->id}/assets", [
            'file' => UploadedFile::fake()->create('feed.png', 100, 'image/png'),
        ])->assertSessionHasNoErrors();
        $this->assertLogged(LogAction::AssetUploaded, $project->team, $project);

        $asset = Asset::firstOrFail();
        $asset->update(['status' => AssetStatus::Revisi]);

        $this->post("/tim/assets/{$asset->id}/resubmit", [
            'file' => UploadedFile::fake()->create('feed-v2.png', 100, 'image/png'),
        ])->assertSessionHasNoErrors();
        $this->assertLogged(LogAction::AssetResubmitted, $project->team, $project);
    }

    public function test_report_download_is_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/laporan/unduh?bulan=2026-02')->assertOk();

        $this->assertLogged(LogAction::ReportDownloaded, $admin);
    }

    public function test_client_verification_is_logged_and_long_notes_are_shortened(): void
    {
        $project = $this->project();

        $this->actingAs($project->client)->post("/portal/assets/{$this->asset($project)->id}/approve");
        $this->assertLogged(LogAction::AssetApproved, $project->client, $project);

        $this->post("/portal/assets/{$this->asset($project)->id}/revision", ['note' => str_repeat('a', 1000)]);
        $this->assertLogged(LogAction::RevisionRequested, $project->client, $project);

        $detail = ActivityLog::where('action', LogAction::RevisionRequested->value)->value('detail');
        $this->assertLessThanOrEqual(255, mb_strlen($detail));
    }

    public function test_rejected_second_decision_is_not_logged(): void
    {
        $project = $this->project();
        $asset = $this->asset($project);

        $this->actingAs($project->client)->post("/portal/assets/{$asset->id}/approve");
        $this->post("/portal/assets/{$asset->id}/approve");

        $this->assertSame(1, ActivityLog::where('action', LogAction::AssetApproved->value)->count());
    }

    public function test_team_sees_only_logs_of_assigned_projects_and_own_access(): void
    {
        $project = $this->project();
        $other = $this->project();
        ActivityLog::record(LogAction::StageUpdated, $project->team, 'log proyek sendiri', $project);
        ActivityLog::record(LogAction::StageUpdated, $other->team, 'log proyek lain', $other);
        ActivityLog::record(LogAction::Login, $project->team, 'login sendiri');
        ActivityLog::record(LogAction::Login, $other->team, 'login orang lain');

        $this->actingAs($project->team)->get('/tim/log')
            ->assertOk()
            ->assertSee('log proyek sendiri')
            ->assertSee('login sendiri')
            ->assertDontSee('log proyek lain')
            ->assertDontSee('login orang lain');
    }

    public function test_client_cannot_open_logs(): void
    {
        $client = User::factory()->create(['role' => Role::Klien->value]);

        $this->actingAs($client)->get('/tim/log')->assertForbidden();
        $this->get('/admin/log')->assertForbidden();
    }

    public function test_log_can_be_filtered_by_module(): void
    {
        $admin = $this->admin();
        ActivityLog::record(LogAction::Login, $admin, 'catatan login');
        ActivityLog::record(LogAction::UserCreated, $admin, 'catatan akun');

        $this->actingAs($admin)->get('/admin/log?bidang=pengguna')
            ->assertOk()
            ->assertSee('catatan akun')
            ->assertDontSee('catatan login');

        $this->get('/admin/log?bidang=rekap')->assertSee('Belum ada aktivitas pada bidang Rekap Progress Bulanan');
        $this->get('/admin/log?bidang=ngawur')->assertOk()->assertSee('catatan login');
    }

    public function test_log_time_is_shown_in_wib(): void
    {
        $admin = $this->admin();
        $this->travelTo('2026-05-01 20:30:00');
        ActivityLog::record(LogAction::Login, $admin);

        $this->actingAs($admin)->get('/admin/log')->assertSee('02 May 2026 03:30');
    }

    public function test_menus_follow_the_use_case_diagram(): void
    {
        $project = $this->project();

        $this->actingAs($this->admin())->get('/admin')
            ->assertSeeInOrder(['Setup Proyek', 'Setup Pengguna', 'Rekap Progress Bulanan', 'Log Aktivitas']);
        $this->actingAs($project->team)->get('/tim')->assertSeeInOrder(['Setup Tugas', 'Log Aktivitas']);
        $this->actingAs($project->client)->get('/portal')
            ->assertSee('Verifikasi Proyek')
            ->assertDontSee('Log Aktivitas');
    }

    private function assertLogged(LogAction $action, User $actor, ?Project $project = null): void
    {
        $this->assertDatabaseHas('activity_logs', [
            'action' => $action->value,
            'actor_id' => $actor->id,
            'project_id' => $project?->id,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => Role::Admin->value]);
    }

    private function project(): Project
    {
        $project = Project::factory()->create();

        foreach (Stage::cases() as $stage) {
            Task::create([
                'project_id' => $project->id,
                'stage' => $stage->value,
                'status' => TaskStatus::Belum->value,
            ]);
        }

        return $project;
    }

    private function asset(Project $project): Asset
    {
        return Asset::create([
            'project_id' => $project->id,
            'uploaded_by' => $project->team_id,
            'name' => 'aset.png',
            'path' => 'assets/aset.png',
            'type' => 'image/png',
            'size_bytes' => 1024,
        ]);
    }
}
