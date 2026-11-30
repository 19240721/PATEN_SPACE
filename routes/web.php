<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CamatController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserAccountController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return match (Auth::user()->role) {
            'camat' => redirect()->route('camat.dashboard'),
            'masyarakat' => redirect()->route('masyarakat.dashboard'),
            default => redirect()->route('petugas.dashboard'),
        };
    }

    return redirect()->route('masyarakat.dashboard');
});

Route::get('/dashboard', function () {
    if (!Auth::check()) {
        return redirect()->route('masyarakat.dashboard');
    }

    return match (Auth::user()->role) {
        'masyarakat' => redirect()->route('masyarakat.dashboard'),
        'camat' => redirect()->route('camat.dashboard'),
        default => redirect()->route('petugas.dashboard'),
    };
})->name('dashboard');

Route::get('/permohonan', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    return match (Auth::user()->role) {
        'masyarakat' => redirect()->route('masyarakat.permohonan.create'),
        default => redirect()->route('pendaftaran.create'),
    };
})->name('permohonan');

Route::get('/pendaftaran', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    return match (Auth::user()->role) {
        'masyarakat' => redirect()->route('masyarakat.permohonan.create'),
        default => redirect()->route('pendaftaran.create'),
    };
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/login/masyarakat', [AuthController::class, 'showCitizenLogin'])->name('login.citizen');
Route::post('/login/masyarakat', [AuthController::class, 'loginCitizen'])->name('login.citizen.store');
Route::get('/login/captcha', [AuthController::class, 'captchaImage'])->name('login.captcha');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('account.register');
Route::post('/daftar', [AuthController::class, 'register'])->name('account.register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Forgot Password routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
    Route::get('/profil-akun', [ProfileController::class, 'edit'])->name('account.profile');
    Route::get('/profil-akun/data', [ProfileController::class, 'editData'])->name('account.profile.data');
    Route::put('/profil-akun/data', [ProfileController::class, 'updateData'])->name('account.profile.data.update');
    Route::get('/profil-akun/password', [ProfileController::class, 'editPassword'])->name('account.profile.password');
    Route::put('/profil-akun/password', [ProfileController::class, 'updatePassword'])->name('account.profile.password.update');
    Route::get('/profil-akun/pengaturan', [ProfileController::class, 'settings'])->name('account.profile.settings');
});
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('account.users.')->group(function () {
    Route::get('/akun-baru', [UserAccountController::class, 'create'])->name('create');
    Route::post('/akun-baru', [UserAccountController::class, 'store'])->name('store');
});

Route::get('/masyarakat/dashboard', [PendaftaranController::class, 'citizenDashboard'])->name('masyarakat.dashboard');

Route::middleware(['auth', 'role:masyarakat'])->prefix('masyarakat')->name('masyarakat.')->group(function () {
    Route::get('/riwayat', [PendaftaranController::class, 'citizenRiwayat'])->name('riwayat');
    Route::get('/permohonan', [PendaftaranController::class, 'citizenCreate'])->name('permohonan.create');
    Route::post('/permohonan', [PendaftaranController::class, 'store'])->name('permohonan.store');
    Route::get('/permohonan/{pendaftaran}/sukses', [PendaftaranController::class, 'citizenSuccess'])->name('permohonan.success');
    Route::get('/permohonan/{pendaftaran}/sptjm', [PendaftaranController::class, 'cetakSptjm'])->name('permohonan.sptjm');
    Route::get('/permohonan/{pendaftaran}/dokumen/{index}', [PendaftaranController::class, 'document'])->name('dokumen');
    Route::post('/notifikasi/{notification}/baca', [PendaftaranController::class, 'markStatusNotificationRead'])->name('notifikasi.read');
});

Route::get('/petugas/dashboard', [PendaftaranController::class, 'petugasDashboard'])->middleware(['auth', 'role:petugas'])->name('petugas.dashboard');

Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/permohonan', [PendaftaranController::class, 'permohonanMasuk'])->name('permohonan.index');
    Route::get('/permohonan/{pendaftaran}', [PendaftaranController::class, 'showPermohonan'])->name('permohonan.show');
    Route::get('/permohonan/{pendaftaran}/formulir', [PendaftaranController::class, 'cetakFormulir'])->name('permohonan.formulir');
    Route::get('/permohonan/{pendaftaran}/sptjm', [PendaftaranController::class, 'cetakSptjm'])->name('permohonan.sptjm');
    Route::patch('/permohonan/{pendaftaran}/status', [PendaftaranController::class, 'updateStatus'])->name('permohonan.status');
});

Route::middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
    Route::get('/laporan', [PendaftaranController::class, 'laporan'])->name('laporan');
    Route::get('/semua-data', [PendaftaranController::class, 'semuaData'])->name('pendaftaran.index');
    Route::get('/pelayanan/{jenisLayanan}', [PendaftaranController::class, 'layanan'])->name('pelayanan.index');
    Route::get('/pendaftaran/create', [PendaftaranController::class, 'create'])->name('pendaftaran.create');
    Route::post('/pendaftaran', [PendaftaranController::class, 'store'])->name('pendaftaran.store');
    Route::get('/pendaftaran/success', [PendaftaranController::class, 'success'])->name('pendaftaran.success');
    Route::get('/pendaftaran/{pendaftaran}/edit', [PendaftaranController::class, 'edit'])->name('pendaftaran.edit');
    Route::put('/pendaftaran/{pendaftaran}', [PendaftaranController::class, 'update'])->name('pendaftaran.update');
    Route::delete('/pendaftaran/{pendaftaran}', [PendaftaranController::class, 'destroy'])->name('pendaftaran.destroy');
    Route::get('/pendaftaran/{pendaftaran}/formulir', [PendaftaranController::class, 'cetakFormulir'])->name('pendaftaran.formulir');
    Route::get('/pendaftaran/{pendaftaran}/sptjm', [PendaftaranController::class, 'cetakSptjm'])->name('pendaftaran.sptjm');
    Route::get('/pendaftaran/{pendaftaran}/dokumen/{index}', [PendaftaranController::class, 'document'])->name('pendaftaran.document');
});

Route::get('/camat', fn () => redirect()->route('camat.dashboard'))->name('camat.home');
Route::middleware(['auth', 'role:camat'])->prefix('camat')->name('camat.')->group(function () {
    Route::get('/dashboard', [CamatController::class, 'dashboard'])->name('dashboard');
    Route::get('/monitoring', [CamatController::class, 'monitoring'])->name('monitoring');
    Route::get('/statistik', [CamatController::class, 'statistik'])->name('statistik');
    Route::get('/laporan', [CamatController::class, 'laporan'])->name('laporan');
    Route::get('/laporan/cetak', [CamatController::class, 'cetak'])->name('laporan.cetak');
    Route::get('/aktivitas', [CamatController::class, 'aktivitas'])->name('aktivitas');
    Route::get('/notifikasi', [CamatController::class, 'notifikasi'])->name('notifikasi');
    Route::get('/profil', [CamatController::class, 'profil'])->name('profil');
    Route::put('/profil', [CamatController::class, 'updateProfil'])->name('profil.update');
    Route::get('/profil/foto', [CamatController::class, 'fotoProfil'])->name('profil.foto');
});
