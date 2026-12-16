<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleBasedApplicationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_registration_creates_a_masyarakat_account(): void
    {
        $response = $this->post(route('account.register.store'), [
            'name' => 'Warga Jatisari',
            'phone' => '081234567890',
            'email' => 'warga@example.test',
            'password' => 'Paten@12345',
            'password_confirmation' => 'Paten@12345',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('login.citizen'));
        $this->assertDatabaseHas('users', [
            'email' => 'warga@example.test',
            'nik' => null,
            'role' => 'masyarakat',
        ]);
    }

    public function test_only_citizen_login_page_has_public_registration_link(): void
    {
        $staffLogin = $this->get(route('login'));
        $staffLogin->assertOk()
            ->assertDontSee('Login Petugas')
            ->assertDontSee('Buka Dashboard Masyarakat')
            ->assertDontSee(route('masyarakat.dashboard'))
            ->assertDontSee('citizen-login-page')
            ->assertDontSee(route('account.register'));

        $citizenLogin = $this->get(route('login.citizen'));
        $citizenLogin->assertOk()
            ->assertSee(route('account.register'))
            ->assertSee(route('login.citizen.store'))
            ->assertSee(route('masyarakat.dashboard'))
            ->assertDontSee('Login Petugas / Camat')
            ->assertDontSee(route('login').'"', false)
            ->assertSee('citizen-login-page');

        $citizenRegistration = $this->get(route('account.register'));
        $citizenRegistration->assertOk()
            ->assertSee('citizen-account-page')
            ->assertSee('Daftar Akun Masyarakat')
            ->assertDontSee('name="nik"', false)
            ->assertSee('/images/paten-building.jpg');
    }

    public function test_citizen_login_endpoint_allows_all_roles_and_redirects_by_role(): void
    {
        $citizen = User::factory()->create([
            'email' => 'warga-multi@example.test',
            'password' => 'Paten@12345',
            'role' => 'masyarakat',
        ]);

        $petugas = User::factory()->create([
            'email' => 'petugas-login@example.test',
            'password' => 'Paten@12345',
            'role' => 'petugas',
        ]);

        $camat = User::factory()->create([
            'email' => 'camat-login@example.test',
            'password' => 'Paten@12345',
            'role' => 'camat',
        ]);

        $this->withSession(['login_captcha' => 'ABC'])
            ->post(route('login.citizen.store'), [
                'email' => $citizen->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        auth()->logout();

        $this->withSession([
            'login_captcha' => 'ABC',
            'url.intended' => route('masyarakat.permohonan.create'),
        ])
            ->post(route('login.citizen.store'), [
                'email' => $petugas->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('petugas.dashboard'));

        auth()->logout();

        $this->withSession(['login_captcha' => 'ABC'])
            ->post(route('login.citizen.store'), [
                'email' => $camat->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('camat.dashboard'));
    }

    public function test_staff_login_endpoint_allows_all_roles_and_redirects_by_role(): void
    {
        $citizen = User::factory()->create([
            'email' => 'warga-login@example.test',
            'password' => 'Paten@12345',
            'role' => 'masyarakat',
        ]);

        $petugas = User::factory()->create([
            'email' => 'petugas-via-login@example.test',
            'password' => 'Paten@12345',
            'role' => 'petugas',
        ]);

        $camat = User::factory()->create([
            'email' => 'camat-via-login@example.test',
            'password' => 'Paten@12345',
            'role' => 'camat',
        ]);

        $this->withSession([
            'login_captcha' => 'ABC',
            'url.intended' => route('petugas.dashboard'),
        ])
            ->post(route('login.store'), [
                'email' => $citizen->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('masyarakat.dashboard'));

        auth()->logout();

        $this->withSession(['login_captcha' => 'ABC'])
            ->post(route('login.store'), [
                'email' => $petugas->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('petugas.dashboard'));

        auth()->logout();

        $this->withSession(['login_captcha' => 'ABC'])
            ->post(route('login.store'), [
                'email' => $camat->email,
                'password' => 'Paten@12345',
                'captcha' => 'ABC',
            ])
            ->assertRedirect(route('camat.dashboard'));
    }

    public function test_masyarakat_application_is_added_to_the_petugas_queue(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create([
            'nik' => '3200000000000002',
            'role' => 'masyarakat',
        ]);

        $response = $this->actingAs($citizen)->post(route('masyarakat.permohonan.store'), [
            'nama_lengkap' => $citizen->name,
            'nik' => $citizen->nik,
            'alamat' => 'Jatisari, Karawang',
            'jenis_layanan' => 'KK',
            'tanggal_daftar' => now()->toDateString(),
            'status' => 'Selesai',
            'documents' => [UploadedFile::fake()->create('kartu-keluarga.pdf', 100, 'application/pdf')],
        ]);

        $application = Pendaftaran::where('user_id', $citizen->id)->firstOrFail();
        $response->assertRedirect(route('masyarakat.permohonan.success', $application));
        $this->assertSame('Baru', $application->status);
        $this->assertSame('masyarakat', $application->intake_source);
        $this->assertCount(1, $application->documents);

        $this->actingAs($citizen)
            ->get(route('masyarakat.dokumen', [$application, 0]))
            ->assertOk();

        $anotherCitizen = User::factory()->create(['role' => 'masyarakat']);
        $this->actingAs($anotherCitizen)
            ->get(route('masyarakat.dokumen', [$application, 0]))
            ->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'petugas']))
            ->get(route('pendaftaran.index'))
            ->assertOk()
            ->assertSee('Daring')
            ->assertSee('kartu-keluarga.pdf');
    }

    public function test_masyarakat_can_submit_permohonan_without_explicit_alamat_field(): void
    {
        $citizen = User::factory()->create([
            'name' => 'Sarinah',
            'role' => 'masyarakat',
            'nik' => null,
        ]);

        $response = $this->actingAs($citizen)->post(route('masyarakat.permohonan.store'), [
            'nama_lengkap' => 'Sarinah',
            'nik' => '3214116909020002',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '2005-07-19',
            'jalan' => 'Dusun Kertajaya',
            'rt' => '001',
            'rw' => '001',
            'desa' => 'Balonggandu',
            'jenis_layanan' => 'KTP',
            'alasan_pembaruan' => 'Rusak',
            'tanggal_daftar' => '2026-11-04',
        ]);

        $pendaftaran = Pendaftaran::where('nik', '3214116909020002')->firstOrFail();
        $response->assertRedirect(route('masyarakat.permohonan.success', $pendaftaran));
        $this->assertStringContainsString('Dusun Kertajaya', $pendaftaran->alamat);
        $this->assertStringContainsString('Balonggandu', $pendaftaran->alamat);
        $this->assertSame('3214116909020002', $citizen->fresh()->nik);
    }

    public function test_petugas_can_register_a_walk_in_application(): void
    {
        $petugas = User::factory()->create(['name' => 'Petugas Loket', 'role' => 'petugas']);

        $response = $this->actingAs($petugas)->post(route('pendaftaran.store'), [
            'nama_lengkap' => 'Warga tanpa ponsel',
            'nik' => '3200000000000003',
            'alamat' => 'Desa Jatisari',
            'jenis_layanan' => 'KTP',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('pendaftaran.success'));
        $this->assertDatabaseHas('pendaftarans', [
            'nik' => '3200000000000003',
            'status' => 'Baru',
            'intake_source' => 'petugas',
            'petugas' => 'Petugas Loket',
        ]);

        $queueResponse = $this->actingAs($petugas)->get(route('petugas.permohonan.index'));
        $queueResponse->assertOk()
            ->assertSee('Warga tanpa ponsel')
            ->assertSee('Loket (Petugas)');
    }

    public function test_roles_cannot_open_another_roles_pages(): void
    {
        $citizen = User::factory()->create(['role' => 'masyarakat']);

        $this->actingAs($citizen)->get(route('pendaftaran.index'))->assertForbidden();
        $this->actingAs($citizen)->get(route('camat.dashboard'))->assertForbidden();
    }

    public function test_dashboard_dispatches_each_role_to_its_own_homepage(): void
    {
        $citizen = User::factory()->create(['role' => 'masyarakat']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $camat = User::factory()->create(['role' => 'camat']);

        $this->actingAs($citizen)->get(route('dashboard'))->assertRedirect(route('masyarakat.dashboard'));
        $this->actingAs($petugas)->get(route('dashboard'))->assertRedirect(route('petugas.dashboard'));
        $this->actingAs($camat)->get(route('dashboard'))->assertRedirect(route('camat.dashboard'));
    }

    public function test_visiting_home_redirects_based_on_user_role(): void
    {
        $citizen = User::factory()->create(['role' => 'masyarakat']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $camat = User::factory()->create(['role' => 'camat']);

        $this->actingAs($citizen)
            ->get('/')
            ->assertRedirect(route('masyarakat.dashboard'));

        $this->actingAs($petugas)
            ->get('/')
            ->assertRedirect(route('petugas.dashboard'));

        $this->actingAs($camat)
            ->get('/')
            ->assertRedirect(route('camat.dashboard'));

        auth()->logout();

        $this->get('/')
            ->assertRedirect(route('masyarakat.dashboard'));
    }

    public function test_legacy_operator_role_can_open_the_petugas_dashboard(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Pelayanan Berdasarkan Jenis');
    }

    public function test_dashboard_and_incoming_requests_share_the_same_staff_navigation(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $menuItems = ['Dashboard', 'Pendaftaran Baru', 'Daftar Permohonan', 'Semua Data', 'Data dan Laporan'];

        $dashboard = $this->actingAs($petugas)->get(route('petugas.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Menu Utama');
        $dashboard->assertDontSee('<details class="service-menu" open>', false);
        $dashboard->assertDontSee('<summary class="nav-item service-menu-toggle">', false);
        foreach ($menuItems as $menuItem) {
            $dashboard->assertSee($menuItem);
        }

        $incomingRequests = $this->get(route('petugas.permohonan.index'));
        $incomingRequests->assertOk();
        $incomingRequests->assertSee('Menu Utama');
        $incomingRequests->assertDontSee('<details class="service-menu" open>', false);
        $incomingRequests->assertDontSee('<summary class="nav-item service-menu-toggle">', false);
        foreach ($menuItems as $menuItem) {
            $incomingRequests->assertSee($menuItem);
        }

        $allData = $this->get(route('pendaftaran.index'));
        $allData->assertOk();
        $allData->assertSee('Menu Utama');
        $allData->assertSee('<a href="'.route('pendaftaran.index').'" class="nav-item active" aria-current="page">', false);
        $allData->assertDontSee('<details class="service-menu" open>', false);
        foreach ($menuItems as $menuItem) {
            $allData->assertSee($menuItem);
        }
    }

    public function test_user_can_update_their_profile_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Petugas Lama',
            'email' => 'petugas-lama@example.test',
            'nik' => '3200000000000010',
            'phone' => '081234567890',
            'password' => 'KataSandi@123',
            'role' => 'petugas',
        ]);

        $this->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Pengaturan')
            ->assertDontSee('name="name"', false);

        $this->get(route('account.profile.data'))->assertOk()->assertSee('Ubah Data Profil');
        $this->get(route('account.profile.password'))->assertOk()->assertSee('Ubah Password');
        $this->get(route('account.profile.settings'))
            ->assertOk()
            ->assertSee('Keamanan Akun');

        $this->put(route('account.profile.data.update'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas-baru@example.test',
            'nik' => '3200000000000011',
            'phone' => '081234567891',
        ])->assertRedirect(route('account.profile'));

        $this->put(route('account.profile.password.update'), [
            'current_password' => 'KataSandi@123',
            'password' => 'KataSandiBaru@123',
            'password_confirmation' => 'KataSandiBaru@123',
        ])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Petugas Baru', $user->name);
        $this->assertSame('petugas-baru@example.test', $user->email);
        $this->assertSame('3200000000000011', $user->nik);
        $this->assertSame('petugas', $user->role);
        $this->assertTrue(password_verify('KataSandiBaru@123', $user->password));
    }

    public function test_petugas_can_create_masyarakat_or_petugas_accounts(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($petugas)
            ->get(route('account.users.create'))
            ->assertOk()
            ->assertSee('Buat Akun Baru')
            ->assertSee('Masyarakat')
            ->assertSee('Petugas');

        $this->post(route('account.users.store'), [
            'name' => 'Warga Baru',
            'nik' => '3200000000000012',
            'phone' => '081234567892',
            'email' => 'warga-baru@example.test',
            'role' => 'masyarakat',
            'password' => 'KataSandi@123',
            'password_confirmation' => 'KataSandi@123',
        ])
            ->assertRedirect(route('account.users.create'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'warga-baru@example.test',
            'role' => 'masyarakat',
        ]);

        $this->from(route('account.users.create'))
            ->post(route('account.users.store'), [
                'name' => 'Camat Baru',
                'nik' => '3200000000000013',
                'phone' => '081234567893',
                'email' => 'camat-baru@example.test',
                'role' => 'camat',
                'password' => 'KataSandi@123',
                'password_confirmation' => 'KataSandi@123',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'camat-baru@example.test']);
    }

    public function test_non_petugas_cannot_open_create_account_page(): void
    {
        $camat = User::factory()->create(['role' => 'camat']);

        $this->actingAs($camat)
            ->get(route('account.users.create'))
            ->assertForbidden();
    }

    public function test_each_operational_role_can_open_its_registration_form(): void
    {
        $citizen = User::factory()->create([
            'nik' => '3200000000000004',
            'role' => 'masyarakat',
        ]);
        $petugas = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($citizen)
            ->get(route('masyarakat.permohonan.create'))
            ->assertOk()
            ->assertSee('Kirim Permohonan');

        $this->actingAs($petugas)
            ->get(route('pendaftaran.create'))
            ->assertOk()
            ->assertSee('belum memiliki ponsel');
    }

    public function test_petugas_can_view_and_print_application_formulir_with_signature_and_materai(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $application = Pendaftaran::create([
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3215000000000001',
            'alamat' => 'Desa Cirejag RT 01 RW 02',
            'jenis_layanan' => 'KK',
            'tanggal_daftar' => '2026-11-01',
            'status' => 'Baru',
            'intake_source' => 'masyarakat',
        ]);

        $response = $this->actingAs($petugas)->get(route('petugas.permohonan.formulir', $application));

        $response->assertOk()
            ->assertSee('FORMULIR PERMOHONAN PELAYANAN ADMINISTRASI')
            ->assertSee('Budi Santoso')
            ->assertSee('3215000000000001')
            ->assertSee('MATERAI TEMPEL')
            ->assertSee('Rp 10.000,-')
            ->assertSee('Pemohon,')
            ->assertSee('Petugas Pelayanan PATEN Jatisari');

        // Pastikan layanan non-materai (seperti KTP atau PRR) tidak menampilkan kotak materai
        $ktpApp = Pendaftaran::create([
            'nama_lengkap' => 'Ahmad Fauzi',
            'nik' => '3215000000000002',
            'jenis_layanan' => 'KTP',
            'tanggal_daftar' => '2026-11-01',
            'status' => 'Baru',
        ]);
        $ktpResponse = $this->actingAs($petugas)->get(route('petugas.permohonan.formulir', $ktpApp));
        $ktpResponse->assertOk()
            ->assertDontSee('MATERAI TEMPEL');

        // Test list shows verification link, detail page shows print link
        $listResponse = $this->actingAs($petugas)->get(route('petugas.permohonan.index'));
        $listResponse->assertOk()
            ->assertSee('Verifikasi')
            ->assertSee(route('petugas.permohonan.show', $application));

        $detailResponse = $this->actingAs($petugas)->get(route('petugas.permohonan.show', $application));
        $detailResponse->assertOk()
            ->assertSee(route('petugas.permohonan.formulir', $application))
            ->assertSee('dashboard-page')
            ->assertDontSee('<details class="service-menu" open>', false)
            ->assertSee('Daftar Permohonan');

        // Test PDF streaming if DomPDF installed, otherwise renders printable view
        $pdfResponse = $this->actingAs($petugas)->get(route('petugas.permohonan.formulir', [$application, 'pdf' => 1]));
        $pdfResponse->assertOk();
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdfResponse->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_detail_permohonan_renders_uploaded_documents_and_supports_photo_preview(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('ktp-asli.jpg');
        $storedPath = $file->store('pendaftaran/test', 'local');

        $petugas = User::factory()->create(['role' => 'petugas']);
        $application = Pendaftaran::create([
            'nama_lengkap' => 'Siti Rukoyah',
            'nik' => '3215000000000099',
            'alamat' => 'Desa Cirejag',
            'jenis_layanan' => 'KTP',
            'tanggal_daftar' => '2026-11-04',
            'status' => 'Baru',
            'intake_source' => 'masyarakat',
            'documents' => [
                [
                    'path' => $storedPath,
                    'original_name' => 'ktp-asli.jpg',
                ],
            ],
        ]);

        $detail = $this->actingAs($petugas)->get(route('petugas.permohonan.show', $application));
        $detail->assertOk()
            ->assertSee('Lampiran Berkas & Foto Dokumen', false)
            ->assertSee('ktp-asli.jpg')
            ->assertSee(route('pendaftaran.document', [$application, 0, 'preview' => 1]));

        $previewResponse = $this->actingAs($petugas)->get(route('pendaftaran.document', [$application, 0, 'preview' => 1]));
        $previewResponse->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="ktp-asli.jpg"');
    }

    public function test_citizen_dashboard_displays_user_badge_linking_to_profile(): void
    {
        $citizen = User::factory()->create([
            'name' => 'Sandy Aulia',
            'role' => 'masyarakat',
        ]);

        $response = $this->actingAs($citizen)->get(route('masyarakat.dashboard'));

        $response->assertOk()
            ->assertSee(route('profil'))
            ->assertSee('Sandy Aulia')
            ->assertSee('mob-user-badge', false)
            ->assertSee('mob-user-badge-name', false);
    }

    public function test_citizen_pages_render_responsive_layout_without_fake_phone_status_bar(): void
    {
        $citizen = User::factory()->create([
            'name' => 'Sandy Aulia',
            'role' => 'masyarakat',
        ]);

        foreach ([
            route('masyarakat.dashboard'),
            route('masyarakat.riwayat'),
            route('masyarakat.permohonan.create'),
            route('profil'),
            route('account.profile'),
            route('account.profile.data'),
            route('account.profile.password'),
        ] as $url) {
            $this->actingAs($citizen)
                ->get($url)
                ->assertOk()
                ->assertSee('mob-shell', false)
                ->assertSee('mob-bottom-nav', false)
                ->assertDontSee('phone-status-bar', false)
                ->assertDontSee('psb-battery-unit', false)
                ->assertDontSee('phone-nav-bar', false)
                ->assertDontSee('updatePhoneClock', false);
        }
    }

    public function test_guest_can_access_citizen_dashboard_and_is_redirected_to_citizen_login_when_choosing_service(): void
    {
        $response = $this->get(route('masyarakat.dashboard'));
        $response->assertOk()
            ->assertSee('PATENSPACE')
            ->assertSee('Warga Jatisari')
            ->assertDontSee('Warga Masyarakat')
            ->assertSee(route('login.citizen'))
            ->assertSee('Masuk');

        $serviceResponse = $this->get(route('masyarakat.permohonan.create', ['jenis_layanan' => 'KTP']));
        $serviceResponse->assertRedirect(route('login.citizen'));
    }

    public function test_citizen_can_only_submit_one_application_per_day(): void
    {
        $citizen = User::factory()->create([
            'nik' => '3215000000009999',
            'role' => 'masyarakat',
        ]);

        $payload = [
            'nama_lengkap' => 'Warga Satu',
            'nik' => '3215000000009999',
            'jalan' => 'Jl. Jatisari No. 1',
            'rt' => '01',
            'rw' => '02',
            'desa' => 'Jatisari',
            'kecamatan' => 'Jatisari',
            'jenis_layanan' => 'KTP',
            'no_telepon' => '081234567890',
            'tanggal_daftar' => now()->toDateString(),
        ];

        // First submission succeeds
        $firstResponse = $this->actingAs($citizen)->post(route('masyarakat.permohonan.store'), $payload);
        $firstResponse->assertRedirect();

        // Second submission on the same day is rejected
        $secondResponse = $this->actingAs($citizen)->post(route('masyarakat.permohonan.store'), [
            ...$payload,
            'jenis_layanan' => 'KK',
        ]);
        $secondResponse->assertSessionHasErrors('limit');
    }

    public function test_citizen_without_nik_can_submit_permohonan_even_if_nik_is_used_by_another_user(): void
    {
        User::factory()->create([
            'nik' => '3214116909020002',
            'role' => 'masyarakat',
        ]);

        $citizenWithoutNik = User::factory()->create([
            'nik' => null,
            'role' => 'masyarakat',
        ]);

        $response = $this->actingAs($citizenWithoutNik)->post(route('masyarakat.permohonan.store'), [
            'nama_lengkap' => 'Pemohon Keluarga',
            'nik' => '3214116909020002',
            'jalan' => 'Jl. Jatisari No. 2',
            'rt' => '01',
            'rw' => '02',
            'desa' => 'Jatisari',
            'kecamatan' => 'Jatisari',
            'jenis_layanan' => 'PRR',
            'no_telepon' => '081234567891',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        $pendaftaran = Pendaftaran::where('nik', '3214116909020002')
            ->where('jenis_layanan', 'PRR')
            ->first();

        $this->assertNotNull($pendaftaran);
        $this->assertNull($citizenWithoutNik->fresh()->nik);
        $response->assertRedirect(route('masyarakat.permohonan.success', $pendaftaran));
    }
}
