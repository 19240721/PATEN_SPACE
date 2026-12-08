<?php

namespace App\Http\Controllers;

use App\Models\Pendaftaran;
use App\Models\User;
use App\Notifications\StatusPermohonanNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PendaftaranController extends Controller
{
    private function notifyCitizenOfStatus(Pendaftaran $pendaftaran, ?string $previousStatus = null): void
    {
        if ($previousStatus === $pendaftaran->status || ! StatusPermohonanNotification::supportsStatus($pendaftaran->status)) {
            return;
        }

        $recipient = $pendaftaran->user;
        if ($recipient?->role !== 'masyarakat') {
            return;
        }

        $recipient->notify(new StatusPermohonanNotification($pendaftaran));
    }

    private function normalizeManualDate(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        }

        return $value;
    }

    public function index()
    {
        return view('register');
    }

    /**
     * Menampilkan form pendaftaran.
     */
    public function create()
    {
        return view('register', ['isCitizen' => false]);
    }

    public function citizenRiwayat(Request $request)
    {
        $query = Pendaftaran::where('user_id', $request->user()->id)
            ->latest('tanggal_daftar')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('layanan')) {
            $query->where('jenis_layanan', $request->input('layanan'));
        }
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('jenis_layanan', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        $pendaftarans = $query->get();

        $stats = [
            'total'   => Pendaftaran::where('user_id', $request->user()->id)->count(),
            'baru'    => Pendaftaran::where('user_id', $request->user()->id)->where('status', 'Baru')->count(),
            'proses'  => Pendaftaran::where('user_id', $request->user()->id)->where('status', 'Proses')->count(),
            'selesai' => Pendaftaran::where('user_id', $request->user()->id)->where('status', 'Selesai')->count(),
            'ditolak' => Pendaftaran::where('user_id', $request->user()->id)->where('status', 'Ditolak')->count(),
        ];

        return view('masyarakat.riwayat', compact('pendaftarans', 'stats'));
    }

    public function citizenDashboard(Request $request)
    {
        $user = $request->user();

        if ($user && in_array($user->role, ['petugas', 'operator', 'admin', 'camat'], true)) {
            return redirect()->route(match ($user->role) {
                'camat' => 'camat.dashboard',
                default => 'petugas.dashboard',
            });
        }

        if ($user) {
            $pendaftarans = Pendaftaran::where('user_id', $user->id)
                ->latest('tanggal_daftar')
                ->latest('id')
                ->get();

            $hasSubmittedToday = Pendaftaran::where(function ($query) use ($user) {
                $query->where('user_id', $user->id);
                if (!empty($user->nik)) {
                    $query->orWhere(function ($q) use ($user) {
                        $q->where('nik', $user->nik)
                          ->where('intake_source', 'masyarakat');
                    });
                }
            })
            ->where(function ($query) {
                $query->whereDate('tanggal_daftar', now()->toDateString())
                      ->orWhereDate('created_at', now()->toDateString());
            })
            ->exists();
        } else {
            $pendaftarans = collect();
            $hasSubmittedToday = false;
        }

        $stats = [
            'total' => $pendaftarans->count(),
            'baru' => $pendaftarans->where('status', 'Baru')->count(),
            'proses' => $pendaftarans->where('status', 'Proses')->count(),
            'selesai' => $pendaftarans->where('status', 'Selesai')->count(),
            'ditolak' => $pendaftarans->where('status', 'Ditolak')->count(),
        ];

        return view('masyarakat.dashboard', compact('pendaftarans', 'stats', 'hasSubmittedToday'));
    }

    public function citizenCreate(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->guest(route('login.citizen'))
                ->with('warning', 'Silakan masuk atau login terlebih dahulu untuk mengajukan permohonan layanan.');
        }

        $hasSubmittedToday = Pendaftaran::where(function ($query) use ($user) {
            $query->where('user_id', $user->id);
            if (!empty($user->nik)) {
                $query->orWhere(function ($q) use ($user) {
                    $q->where('nik', $user->nik)
                      ->where('intake_source', 'masyarakat');
                });
            }
        })
        ->where(function ($query) {
            $query->whereDate('tanggal_daftar', now()->toDateString())
                  ->orWhereDate('created_at', now()->toDateString());
        })
        ->exists();

        return view('masyarakat.permohonan', [
            'isCitizen' => true,
            'citizen' => $user,
            'hasSubmittedToday' => $hasSubmittedToday,
        ]);
    }

    public function citizenSuccess(Request $request, Pendaftaran $pendaftaran)
    {
        $isStaff = in_array($request->user()->role, ['petugas', 'operator', 'admin', 'camat'], true);
        abort_unless((int) $pendaftaran->user_id === (int) $request->user()->id || $isStaff, 404);

        return view('masyarakat.success', compact('pendaftaran'));
    }

    public function dashboard()
    {
        $pendaftarans = Pendaftaran::latest('tanggal_daftar')->latest('id')->get();
        $newCitizenCount = Pendaftaran::where('intake_source', 'masyarakat')->where('status', 'Baru')->count();
        $services = [
            ['type' => 'PRR', 'title' => 'PRR / KTP Baru', 'label' => 'PRR', 'icon' => '▤', 'tone' => 'blue'],
            ['type' => 'KTP', 'title' => 'KTP', 'label' => 'KTP', 'icon' => '▣', 'tone' => 'blue'],
            ['type' => 'KK', 'title' => 'Kartu Keluarga', 'label' => 'KK', 'icon' => '♧', 'tone' => 'green'],
            ['type' => 'Akta Lahir', 'title' => 'Akta Kelahiran', 'label' => 'Akta Lahir', 'icon' => '✳', 'tone' => 'gold'],
            ['type' => 'Akta Kematian', 'title' => 'Akta Kematian', 'label' => 'Akta Mati', 'icon' => '▧', 'tone' => 'blue'],
            ['type' => 'Kedatangan', 'title' => 'Kedatangan', 'label' => 'Kedatangan', 'icon' => '⌂', 'tone' => 'green'],
            ['type' => 'Pindah', 'title' => 'Pindah', 'label' => 'Pindah', 'icon' => '→', 'tone' => 'blue'],
        ];

        foreach ($services as &$service) {
            $service['count'] = $pendaftarans->where('jenis_layanan', $service['type'])->count();
        }
        unset($service);

        $year = now()->year;
        $monthlyCounts = collect(range(1, 12))->map(function ($month) use ($pendaftarans, $year) {
            return $pendaftarans->filter(function ($item) use ($month, $year) {
                if (blank($item->tanggal_daftar)) {
                    return false;
                }

                $date = Carbon::parse($item->tanggal_daftar);

                return $date->year === $year && $date->month === $month;
            })->count();
        });
        $monthlyMax = max(1, (int) $monthlyCounts->max());
        $chartPoints = $monthlyCounts->map(function ($count, $index) use ($monthlyMax) {
            $x = 24 + ($index * 432 / 11);
            $y = 128 - ($count / $monthlyMax * 100);

            return round($x, 2).','.round($y, 2);
        })->implode(' ');
        $newFromCitizen = $pendaftarans
            ->where('intake_source', 'masyarakat')
            ->where('status', 'Baru')
            ->count();

        return view('dashboard-operator', [
            'pendaftarans' => $pendaftarans,
            'services' => $services,
            'newFromCitizen' => $newFromCitizen,
            'total' => $pendaftarans->count(),
            'proses' => $pendaftarans->where('status', 'Proses')->count(),
            'selesai' => $pendaftarans->where('status', 'Selesai')->count(),
            'year' => $year,
            'monthlyCounts' => $monthlyCounts,
            'monthlyMax' => $monthlyMax,
            'chartPoints' => $chartPoints,
            'monthLabels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'newCitizenCount' => $newCitizenCount,
        ]);
    }

    public function store(Request $request)
    {
        $isCitizen = $request->user()->role === 'masyarakat';

        if ($isCitizen) {
            $alreadySubmittedToday = Pendaftaran::where(function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
                if ($request->filled('nik')) {
                    $query->orWhere(function ($q) use ($request) {
                        $q->where('nik', $request->input('nik'))
                            ->where('intake_source', 'masyarakat');
                    });
                }
            })
            ->where(function ($query) {
                $query->whereDate('tanggal_daftar', now()->toDateString())
                      ->orWhereDate('created_at', now()->toDateString());
            })
            ->exists();

            if ($alreadySubmittedToday) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'limit' => 'Anda sudah mengajukan 1 permohonan hari ini. Setiap masyarakat hanya boleh mengajukan 1 permohonan setiap harinya.',
                    ]);
            }
        }

        $request->merge([
            'tanggal_lahir' => $this->normalizeManualDate($request->input('tanggal_lahir')),
        ]);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_kepala_keluarga' => ['nullable', 'string', 'max:255'],
            'nik' => [
                'required',
                'string',
                'max:20',
                Rule::unique('pendaftarans')->where(fn ($query) => $query->where('jenis_layanan', $request->input('jenis_layanan'))),
            ],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string'],
            'jalan' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'desa' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'jenis_layanan' => ['required', 'string', Rule::in(['PRR', 'KTP', 'KK', 'Akta Kematian', 'Akta Lahir', 'Kedatangan', 'Pindah'])],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'petugas' => ['nullable', 'string', 'max:255'],
            'bulan' => ['nullable', 'string', 'max:20'],
            'minggu_ke' => ['nullable', 'string', 'max:20'],
            'tanggal_kedatangan' => ['nullable', 'date'],
            'alamat_asal' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'nomor_kk' => ['nullable', 'string', 'max:50'],
            'nama_kk' => ['nullable', 'string', 'max:255'],
            'dusun' => ['nullable', 'string', 'max:255'],
            'hubungan' => ['nullable', 'string', 'max:100'],
            'kepala_keluarga' => ['nullable', 'string', 'max:255'],
            'jumlah_anggota' => ['nullable', 'string', 'max:20'],
            'nama_anak' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin_kk' => ['nullable', 'string', 'max:10'],
            'nik_anak' => ['nullable', 'string', 'max:30'],
            'keterangan_kk' => ['nullable', 'string', 'max:255'],
            'anggota_kk' => ['nullable', 'array'],
            'anggota_kk.*.nama' => ['nullable', 'string', 'max:255'],
            'anggota_kk.*.nik' => ['nullable', 'string', 'max:20'],
            'anggota_kk.*.shdk' => ['nullable', 'string', 'max:100'],
            'perubahan_kk' => ['nullable', 'array'],
            'perubahan_kk.*.semula' => ['nullable', 'string', 'max:255'],
            'perubahan_kk.*.menjadi' => ['nullable', 'string', 'max:255'],
            'perubahan_kk.*.dasar' => ['nullable', 'string', 'max:255'],
            'nama_alm' => ['nullable', 'string', 'max:255'],
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'tempat_meninggal' => ['nullable', 'string', 'max:255'],
            'tanggal_meninggal' => ['nullable', 'date'],
            'keterangan_kematian' => ['nullable', 'string', 'max:255'],
            'sptjm_kematian' => ['nullable', 'boolean'],
            'nik_jenazah' => ['nullable', 'string', 'max:30'],
            'tempat_lahir_jenazah' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_jenazah' => ['nullable', 'string', 'max:50'],
            'alamat_jenazah' => ['nullable', 'string', 'max:500'],
            'penyebab_kematian' => ['nullable', 'string', 'max:255'],
            'yang_menyatakan' => ['nullable', 'string', 'max:255'],
            'nik_yang_menyatakan' => ['nullable', 'string', 'max:30'],
            'hubungan_yang_menyatakan' => ['nullable', 'string', 'max:100'],
            'nik_pelapor' => ['nullable', 'string', 'max:30'],
            'nama_pelapor' => ['nullable', 'string', 'max:255'],
            'nik_ayah' => ['nullable', 'string', 'max:30'],
            'nik_ibu' => ['nullable', 'string', 'max:30'],
            'nik_saksi1' => ['nullable', 'string', 'max:30'],
            'nama_saksi1' => ['nullable', 'string', 'max:255'],
            'nik_saksi2' => ['nullable', 'string', 'max:30'],
            'nama_saksi2' => ['nullable', 'string', 'max:255'],
            'nama_anak_lahir' => ['nullable', 'string', 'max:255'],
            'nama_ayah_lahir' => ['nullable', 'string', 'max:255'],
            'nama_ibu_lahir' => ['nullable', 'string', 'max:255'],
            'berat_badan' => ['nullable', 'string', 'max:50'],
            'panjang_badan' => ['nullable', 'string', 'max:50'],
            'tempat_lahir_detail' => ['nullable', 'string', 'max:255'],
            'nama_kedatangan' => ['nullable', 'string', 'max:255'],
            'nik_kedatangan' => ['nullable', 'string', 'max:30'],
            'alamat_asal_kedatangan' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan_kedatangan' => ['nullable', 'string', 'max:255'],
            'keterangan_kedatangan' => ['nullable', 'string', 'max:255'],
            'nama_pindah' => ['nullable', 'string', 'max:255'],
            'nik_pindah' => ['nullable', 'string', 'max:30'],
            'alamat_asal_pindah' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan_pindah' => ['nullable', 'string', 'max:255'],
            'alasan_pindah' => ['nullable', 'string', 'max:255'],
            'tanggal_daftar' => ['required', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        if ($isCitizen) {
            $validated['nik'] = $request->input('nik') ?: ($request->user()->nik ?? $validated['nik']);
            $validated['status'] = 'Baru';
            $validated['user_id'] = $request->user()->id;
            $validated['intake_source'] = 'masyarakat';
            $validated['petugas'] = null;
            $validated['tanggal_daftar'] = now()->toDateString();
            if (empty($request->user()->nik) && !empty($validated['nik'])) {
                $nikUsedByOther = User::where('nik', $validated['nik'])
                    ->where('id', '!=', $request->user()->id)
                    ->exists();

                if (! $nikUsedByOther) {
                    $request->user()->update(['nik' => $validated['nik']]);
                }
            }
        } else {
            $validated['status'] = $validated['status'] ?? 'Baru';
            $validated['intake_source'] = 'petugas';
            $validated['petugas'] = $request->user()->name;
        }

        if (blank($validated['alamat'] ?? null)) {
            $parts = array_filter([
                $validated['jalan'] ?? null,
                (filled($validated['rt'] ?? null) || filled($validated['rw'] ?? null))
                    ? 'RT ' . ($validated['rt'] ?? '-') . ' / RW ' . ($validated['rw'] ?? '-')
                    : null,
                filled($validated['desa'] ?? null) ? 'Desa ' . $validated['desa'] : null,
                filled($validated['kecamatan'] ?? null) ? 'Kec. ' . $validated['kecamatan'] : 'Kec. Jatisari',
            ]);
            $validated['alamat'] = !empty($parts) ? implode(', ', $parts) : '-';
        }

        if (in_array($validated['jenis_layanan'] ?? null, ['KK', 'Kedatangan', 'Pindah'], true)) {
            $validated['tempat_lahir'] = null;
            $validated['tanggal_lahir'] = null;
        }

        unset($validated['documents']);

        // Filter baris kosong anggota_kk
        if (isset($validated['anggota_kk'])) {
            $validated['anggota_kk'] = array_values(array_filter(
                $validated['anggota_kk'],
                fn($r) => !empty($r['nama']) || !empty($r['nik'])
            ));
            if (empty($validated['anggota_kk'])) {
                unset($validated['anggota_kk']);
            }
        }

        // Filter baris kosong perubahan_kk
        if (isset($validated['perubahan_kk'])) {
            $validated['perubahan_kk'] = array_values(array_filter(
                $validated['perubahan_kk'],
                fn($r) => !empty($r['semula']) || !empty($r['menjadi'])
            ));
            if (empty($validated['perubahan_kk'])) {
                unset($validated['perubahan_kk']);
            }
        }

        $pendaftaran = Pendaftaran::create($validated);

        $documents = $this->storeDocuments($request, $pendaftaran);
        if ($documents !== []) {
            $pendaftaran->update(['documents' => $documents]);
        }

        if ($isCitizen) {
            $this->notifyCitizenOfStatus($pendaftaran);

            return redirect()->route('masyarakat.permohonan.success', $pendaftaran);
        }

        return redirect()->route('pendaftaran.success')->with('success', 'Pendaftaran berhasil disimpan.');
    }

    public function success()
    {
        $pendaftaran = Pendaftaran::latest()->first();

        return view('register-success', compact('pendaftaran'));
    }

    public function document(Request $request, Pendaftaran $pendaftaran, int $index)
    {
        $isStaff = in_array($request->user()->role, ['petugas', 'operator', 'admin', 'camat'], true);
        abort_unless($isStaff || (int) $pendaftaran->user_id === (int) $request->user()->id, 404);

        $document = $pendaftaran->documents[$index] ?? null;
        abort_unless($document && Storage::disk('local')->exists($document['path']), 404);

        if ($request->boolean('preview')) {
            $fullPath = Storage::disk('local')->path($document['path']);
            $mime = Storage::disk('local')->mimeType($document['path']) ?: 'application/octet-stream';

            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.($document['original_name'] ?? 'dokumen').'"',
            ]);
        }

        return Storage::disk('local')->download(
            $document['path'],
            $document['original_name']
        );
    }

    private function storeDocuments(Request $request, Pendaftaran $pendaftaran): array
    {
        $documents = [];

        foreach ($request->file('documents', []) as $file) {
            $path = $file->store('pendaftaran/'.$pendaftaran->id, 'local');
            if (! $path) {
                throw new \RuntimeException('Dokumen pendaftaran gagal disimpan.');
            }

            $documents[] = [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ];
        }

        return $documents;
    }

    /**
     * Menampilkan halaman laporan.
     */
    public function laporan(Request $request)
    {
        $query = Pendaftaran::query()->latest('tanggal_daftar')->latest('id');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('petugas', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenis_layanan')) {
            $query->where('jenis_layanan', $request->input('jenis_layanan'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tanggal_awal')) {
            $query->whereDate('tanggal_daftar', '>=', $request->input('tanggal_awal'));
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_daftar', '<=', $request->input('tanggal_akhir'));
        }

        $filteredPendaftarans = (clone $query)->get();
        $pendaftarans = $query->paginate(10)->withQueryString();

        // Total seluruh pelayanan sesuai filter
        $totalPelayanan = $filteredPendaftarans->count();

        // Rekap berdasarkan jenis layanan
        $rekapLayanan = $filteredPendaftarans
            ->groupBy('jenis_layanan')
            ->map(function ($items) {
                return $items->count();
            })
            ->sortDesc();

        // Statistik berdasarkan status
        $proses = $filteredPendaftarans
            ->where('status', 'Proses')
            ->count();

        $selesai = $filteredPendaftarans
            ->where('status', 'Selesai')
            ->count();

        // Statistik jenis layanan
        $total = $filteredPendaftarans->count();

        $prr = $filteredPendaftarans
            ->where('jenis_layanan', 'PRR')
            ->count();

        $ktp = $filteredPendaftarans
            ->where('jenis_layanan', 'KTP')
            ->count();

        $kk = $filteredPendaftarans
            ->where('jenis_layanan', 'KK')
            ->count();

        $kartuKuning = $pendaftarans
            ->where('jenis_layanan', 'Kartu Kuning')
            ->count();

        $services = [
            ['type' => 'PRR', 'title' => 'PRR / KTP Baru'],
            ['type' => 'KTP', 'title' => 'KTP'],
            ['type' => 'KK', 'title' => 'Kartu Keluarga'],
            ['type' => 'Akta Lahir', 'title' => 'Akta Kelahiran'],
            ['type' => 'Akta Kematian', 'title' => 'Akta Kematian'],
            ['type' => 'Kedatangan', 'title' => 'Kedatangan'],
            ['type' => 'Pindah', 'title' => 'Pindah'],
        ];
        $newFromCitizen = Pendaftaran::where('intake_source', 'masyarakat')
            ->where('status', 'Baru')
            ->count();

        return view('laporan', compact(
            'pendaftarans',
            'services',
            'newFromCitizen',
            'totalPelayanan',
            'rekapLayanan',
            'total',
            'prr',
            'ktp',
            'kk',
            'kartuKuning',
            'proses',
            'selesai'
        ));
    }

    public function semuaData(Request $request)
    {
        $services = $this->serviceCatalog();

        $query = Pendaftaran::query()->latest('tanggal_daftar');
        if ($request->filled('q')) {
            $term = $request->string('q')->trim()->toString();
            $query->where(fn ($builder) => $builder
                ->where('nama_lengkap', 'like', "%{$term}%")
                ->orWhere('nik', 'like', "%{$term}%"));
        }
        if ($request->filled('jenis_layanan') && isset($services[$request->input('jenis_layanan')])) {
            $query->where('jenis_layanan', $services[$request->input('jenis_layanan')]['service']);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $pendaftarans = $query->get();
        $total = $pendaftarans->count();
        $newFromCitizen = Pendaftaran::where('intake_source', 'masyarakat')
            ->where('status', 'Baru')
            ->count();

        return view('semua-data', compact('pendaftarans', 'services', 'total', 'newFromCitizen'));
    }

    public function layanan(string $jenisLayanan)
    {
        $services = $this->serviceCatalog();
        $columnsByService = [
            'prr' => [
                ['label' => 'Nama', 'field' => 'nama_lengkap'],
                ['label' => 'NIK', 'field' => 'nik'],
                ['label' => 'Tanggal Kedatangan', 'field' => 'tanggal_kedatangan', 'date' => true],
                ['label' => 'Tanggal Daftar', 'field' => 'tanggal_daftar', 'date' => true],
            ],
            'ktp' => [
                ['label' => 'Nama', 'field' => 'nama_lengkap'],
                ['label' => 'NIK', 'field' => 'nik'],
                ['label' => 'Alasan Pembaruan', 'field' => 'alasan_pembaruan'],
                ['label' => 'Tanggal Daftar', 'field' => 'tanggal_daftar', 'date' => true],
            ],
            'kartu-keluarga' => [
                ['label' => 'Nama', 'field' => 'nama_lengkap'],
                ['label' => 'NIK', 'field' => 'nik'],
                ['label' => 'Kepala Keluarga', 'field' => 'nama_kepala_keluarga'],
                ['label' => 'Keterangan', 'field' => 'keterangan_kk'],
                ['label' => 'Tanggal Daftar', 'field' => 'tanggal_daftar', 'date' => true],
            ],
            'akta-kematian' => [
                ['label' => 'Nama Almarhum', 'field' => 'nama_alm'],
                ['label' => 'Nama Pemohon', 'field' => 'nama_lengkap'],
                ['label' => 'NIK', 'field' => 'nik'],
                ['label' => 'Tanggal Meninggal', 'field' => 'tanggal_meninggal', 'date' => true],
            ],
            'akta-kelahiran' => [
                ['label' => 'Nama Anak', 'field' => 'nama_anak_lahir'],
                ['label' => 'Nama Pemohon', 'field' => 'nama_lengkap'],
                ['label' => 'NIK', 'field' => 'nik'],
                ['label' => 'Tanggal Daftar', 'field' => 'tanggal_daftar', 'date' => true],
            ],
            'kedatangan' => [
                ['label' => 'Nama', 'field' => 'nama_kedatangan'],
                ['label' => 'NIK', 'field' => 'nik_kedatangan'],
                ['label' => 'Alamat Asal', 'field' => 'alamat_asal_kedatangan'],
                ['label' => 'Alamat Tujuan', 'field' => 'alamat_tujuan_kedatangan'],
                ['label' => 'Tanggal Kedatangan', 'field' => 'tanggal_kedatangan', 'date' => true],
            ],
            'pindah' => [
                ['label' => 'Nama', 'field' => 'nama_pindah'],
                ['label' => 'NIK', 'field' => 'nik_pindah'],
                ['label' => 'Alamat Asal', 'field' => 'alamat_asal_pindah'],
                ['label' => 'Alamat Tujuan', 'field' => 'alamat_tujuan_pindah'],
                ['label' => 'Alasan', 'field' => 'alasan_pindah'],
            ],
        ];

        abort_unless(isset($services[$jenisLayanan]), 404);

        $serviceTitle = $services[$jenisLayanan]['title'];
        $serviceType = $services[$jenisLayanan]['service'];
        $serviceSlug = $jenisLayanan;
        $columns = $columnsByService[$jenisLayanan];
        $pendaftarans = Pendaftaran::where('jenis_layanan', $serviceType)->latest('tanggal_daftar')->get();

        return view('layanan', compact('services', 'serviceSlug', 'serviceTitle', 'serviceType', 'columns', 'pendaftarans'));
    }

    private function serviceCatalog(): array
    {
        return [
            'prr' => ['title' => 'PRR / KTP Baru', 'service' => 'PRR'],
            'ktp' => ['title' => 'KTP / Pembaharuan', 'service' => 'KTP'],
            'kartu-keluarga' => ['title' => 'Kartu Keluarga', 'service' => 'KK'],
            'akta-kematian' => ['title' => 'Akta Kematian', 'service' => 'Akta Kematian'],
            'akta-kelahiran' => ['title' => 'Akta Kelahiran', 'service' => 'Akta Lahir'],
            'kedatangan' => ['title' => 'Kedatangan', 'service' => 'Kedatangan'],
            'pindah' => ['title' => 'Pindah', 'service' => 'Pindah'],
        ];
    }

    /**
     * Menampilkan form edit data pendaftaran.
     */
    public function edit(Pendaftaran $pendaftaran)
    {
        return view('register', compact('pendaftaran'));
    }

    public function update(Request $request, Pendaftaran $pendaftaran)
    {
        $request->merge([
            'tanggal_lahir' => $this->normalizeManualDate($request->input('tanggal_lahir')),
        ]);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nama_kepala_keluarga' => ['nullable', 'string', 'max:255'],
            'nik' => [
                'required',
                'string',
                'max:20',
                Rule::unique('pendaftarans')
                    ->where(fn ($query) => $query->where('jenis_layanan', $request->input('jenis_layanan')))
                    ->ignore($pendaftaran->id),
            ],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string'],
            'jalan' => ['nullable', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:10'],
            'rw' => ['nullable', 'string', 'max:10'],
            'desa' => ['nullable', 'string', 'max:255'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'jenis_layanan' => ['required', 'string', Rule::in(['PRR', 'KTP', 'KK', 'Akta Kematian', 'Akta Lahir', 'Kedatangan', 'Pindah'])],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'petugas' => ['nullable', 'string', 'max:255'],
            'bulan' => ['nullable', 'string', 'max:20'],
            'minggu_ke' => ['nullable', 'string', 'max:20'],
            'tanggal_kedatangan' => ['nullable', 'date'],
            'alamat_asal' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'nomor_kk' => ['nullable', 'string', 'max:50'],
            'nama_kk' => ['nullable', 'string', 'max:255'],
            'dusun' => ['nullable', 'string', 'max:255'],
            'hubungan' => ['nullable', 'string', 'max:100'],
            'kepala_keluarga' => ['nullable', 'string', 'max:255'],
            'jumlah_anggota' => ['nullable', 'string', 'max:20'],
            'nama_anak' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin_kk' => ['nullable', 'string', 'max:10'],
            'nik_anak' => ['nullable', 'string', 'max:30'],
            'keterangan_kk' => ['nullable', 'string', 'max:255'],
            'anggota_kk' => ['nullable', 'array'],
            'anggota_kk.*.nama' => ['nullable', 'string', 'max:255'],
            'anggota_kk.*.nik' => ['nullable', 'string', 'max:20'],
            'anggota_kk.*.shdk' => ['nullable', 'string', 'max:100'],
            'perubahan_kk' => ['nullable', 'array'],
            'perubahan_kk.*.semula' => ['nullable', 'string', 'max:255'],
            'perubahan_kk.*.menjadi' => ['nullable', 'string', 'max:255'],
            'perubahan_kk.*.dasar' => ['nullable', 'string', 'max:255'],
            'nama_alm' => ['nullable', 'string', 'max:255'],
            'nama_ayah' => ['nullable', 'string', 'max:255'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'tempat_meninggal' => ['nullable', 'string', 'max:255'],
            'tanggal_meninggal' => ['nullable', 'date'],
            'keterangan_kematian' => ['nullable', 'string', 'max:255'],
            'sptjm_kematian' => ['nullable', 'boolean'],
            'nik_jenazah' => ['nullable', 'string', 'max:30'],
            'tempat_lahir_jenazah' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir_jenazah' => ['nullable', 'string', 'max:50'],
            'alamat_jenazah' => ['nullable', 'string', 'max:500'],
            'penyebab_kematian' => ['nullable', 'string', 'max:255'],
            'yang_menyatakan' => ['nullable', 'string', 'max:255'],
            'nik_yang_menyatakan' => ['nullable', 'string', 'max:30'],
            'hubungan_yang_menyatakan' => ['nullable', 'string', 'max:100'],
            'nik_pelapor' => ['nullable', 'string', 'max:30'],
            'nama_pelapor' => ['nullable', 'string', 'max:255'],
            'nik_ayah' => ['nullable', 'string', 'max:30'],
            'nik_ibu' => ['nullable', 'string', 'max:30'],
            'nik_saksi1' => ['nullable', 'string', 'max:30'],
            'nama_saksi1' => ['nullable', 'string', 'max:255'],
            'nik_saksi2' => ['nullable', 'string', 'max:30'],
            'nama_saksi2' => ['nullable', 'string', 'max:255'],
            'nama_anak_lahir' => ['nullable', 'string', 'max:255'],
            'nama_ayah_lahir' => ['nullable', 'string', 'max:255'],
            'nama_ibu_lahir' => ['nullable', 'string', 'max:255'],
            'berat_badan' => ['nullable', 'string', 'max:50'],
            'panjang_badan' => ['nullable', 'string', 'max:50'],
            'tempat_lahir_detail' => ['nullable', 'string', 'max:255'],
            'nama_kedatangan' => ['nullable', 'string', 'max:255'],
            'nik_kedatangan' => ['nullable', 'string', 'max:30'],
            'alamat_asal_kedatangan' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan_kedatangan' => ['nullable', 'string', 'max:255'],
            'keterangan_kedatangan' => ['nullable', 'string', 'max:255'],
            'nama_pindah' => ['nullable', 'string', 'max:255'],
            'nik_pindah' => ['nullable', 'string', 'max:30'],
            'alamat_asal_pindah' => ['nullable', 'string', 'max:255'],
            'alamat_tujuan_pindah' => ['nullable', 'string', 'max:255'],
            'alasan_pindah' => ['nullable', 'string', 'max:255'],
            'alasan_permohonan' => ['nullable', 'string', 'max:255'],
            'alasan_pembaruan' => ['nullable', 'string', 'max:255'],
            'tanggal_daftar' => ['required', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $newDocuments = $this->storeDocuments($request, $pendaftaran);
        if (in_array($validated['jenis_layanan'] ?? null, ['KK', 'Kedatangan', 'Pindah'], true)) {
            $validated['tempat_lahir'] = null;
            $validated['tanggal_lahir'] = null;
        }

        unset($validated['documents']);
        if ($newDocuments !== []) {
            $validated['documents'] = array_merge($pendaftaran->documents ?? [], $newDocuments);
        }
        if (blank($validated['alamat'] ?? null)) {
            $parts = array_filter([
                $validated['jalan'] ?? null,
                (filled($validated['rt'] ?? null) || filled($validated['rw'] ?? null))
                    ? 'RT ' . ($validated['rt'] ?? '-') . ' / RW ' . ($validated['rw'] ?? '-')
                    : null,
                filled($validated['desa'] ?? null) ? 'Desa ' . $validated['desa'] : null,
                filled($validated['kecamatan'] ?? null) ? 'Kec. ' . $validated['kecamatan'] : 'Kec. Jatisari',
            ]);
            $validated['alamat'] = !empty($parts) ? implode(', ', $parts) : ($pendaftaran->alamat ?? '-');
        }

        // Filter baris kosong anggota_kk
        if (isset($validated['anggota_kk'])) {
            $validated['anggota_kk'] = array_values(array_filter(
                $validated['anggota_kk'],
                fn($r) => !empty($r['nama']) || !empty($r['nik'])
            ));
            if (empty($validated['anggota_kk'])) {
                $validated['anggota_kk'] = null;
            }
        }

        // Filter baris kosong perubahan_kk
        if (isset($validated['perubahan_kk'])) {
            $validated['perubahan_kk'] = array_values(array_filter(
                $validated['perubahan_kk'],
                fn($r) => !empty($r['semula']) || !empty($r['menjadi'])
            ));
            if (empty($validated['perubahan_kk'])) {
                $validated['perubahan_kk'] = null;
            }
        }

        $previousStatus = $pendaftaran->status;
        $pendaftaran->update($validated);
        $this->notifyCitizenOfStatus($pendaftaran, $previousStatus);

        try {
            if ($request->user() && in_array(strtolower($request->user()->role ?? ''), ['petugas', 'operator', 'admin'])) {
                \App\Models\AktivitasPelayanan::catat(
                    aktivitas: 'Pembaruan Data ' . ($pendaftaran->jenis_layanan ?? 'Pelayanan'),
                    jenisLayanan: $pendaftaran->jenis_layanan ?? 'Pelayanan',
                    deskripsi: 'Memperbarui data permohonan ' . ($pendaftaran->nama_lengkap ?? '-'),
                    pendaftaran: $pendaftaran,
                    status: 'Berhasil',
                    user: $request->user()
                );
            }
        } catch (\Throwable $e) {}

        return redirect()
            ->route('dashboard')
            ->with('success', 'Data pendaftaran berhasil diperbarui.');
    }

    public function destroy(Pendaftaran $pendaftaran)
    {
        $jenis = $pendaftaran->jenis_layanan ?? 'Pelayanan';
        $nama = $pendaftaran->nama_lengkap ?? '-';

        $pendaftaran->delete();

        try {
            if (auth()->check() && in_array(strtolower(auth()->user()->role ?? ''), ['petugas', 'operator', 'admin'])) {
                \App\Models\AktivitasPelayanan::catat(
                    aktivitas: 'Penghapusan Data ' . $jenis,
                    jenisLayanan: $jenis,
                    deskripsi: 'Menghapus data permohonan ' . $nama,
                    pendaftaran: null,
                    status: 'Berhasil',
                    user: auth()->user()
                );
            }
        } catch (\Throwable $e) {}

        return Redirect::route('dashboard')->with('success', 'Data pendaftaran berhasil dihapus.');
    }

    public function petugasDashboard()
    {
        return $this->dashboard();
    }

    public function permohonanMasuk(Request $request)
    {
        $query = Pendaftaran::query()->latest('tanggal_daftar')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('jenis_layanan')) {
            $query->where('jenis_layanan', $request->input('jenis_layanan'));
        }
        if ($request->filled('sumber')) {
            $query->where('intake_source', $request->input('sumber'));
        }

        $pendaftarans = $query->get();
        $counts = [
            'baru' => Pendaftaran::where('status', 'Baru')->count(),
            'proses' => Pendaftaran::where('status', 'Proses')->count(),
            'selesai' => Pendaftaran::where('status', 'Selesai')->count(),
            'ditolak' => Pendaftaran::where('status', 'Ditolak')->count(),
        ];
        $services = collect($this->serviceCatalog())
            ->map(fn (array $service) => [
                'title' => $service['title'],
                'type' => $service['service'],
            ])
            ->values()
            ->all();

        return view('petugas.permohonan-masuk', compact('pendaftarans', 'counts', 'services'));
    }

    public function showPermohonan(Pendaftaran $pendaftaran)
    {
        $services = collect($this->serviceCatalog())
            ->map(fn (array $service) => [
                'title' => $service['title'],
                'type' => $service['service'],
            ])
            ->values()
            ->all();

        $newCitizenCount = Pendaftaran::where('intake_source', 'masyarakat')
            ->where('status', 'Baru')
            ->count();

        return view('petugas.detail-permohonan', compact('pendaftaran', 'services', 'newCitizenCount'));
    }

    public function cetakFormulir(Request $request, Pendaftaran $pendaftaran)
    {
        $logoPath = public_path('images/logo-karawang.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        if ($request->boolean('pdf') && class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('petugas.formulir-permohonan', [
                'pendaftaran' => $pendaftaran,
                'logoBase64' => $logoBase64,
                'isPdf' => true,
            ]);
            $pdf->setPaper('A4', 'portrait');
            $filename = 'Formulir-PATEN-' . preg_replace('/[^A-Za-z0-9\-]/', '', $pendaftaran->nik) . '-' . $pendaftaran->id . '.pdf';
            return $pdf->stream($filename);
        }

        return view('petugas.formulir-permohonan', [
            'pendaftaran' => $pendaftaran,
            'logoBase64' => $logoBase64,
            'isPdf' => false,
        ]);
    }

    public function cetakSptjm(Request $request, Pendaftaran $pendaftaran)
    {
        $logoPath = public_path('images/logo-karawang.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        if ($request->boolean('pdf') && class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('petugas.sptjm-kematian', [
                'pendaftaran' => $pendaftaran,
                'logoBase64' => $logoBase64,
                'isPdf' => true,
            ]);
            $pdf->setPaper('A4', 'portrait');
            $filename = 'SPTJM-Kematian-' . preg_replace('/[^A-Za-z0-9\-]/', '', $pendaftaran->nik) . '-' . $pendaftaran->id . '.pdf';
            return $pdf->stream($filename);
        }

        return view('petugas.sptjm-kematian', [
            'pendaftaran' => $pendaftaran,
            'logoBase64' => $logoBase64,
            'isPdf' => false,
        ]);
    }

    public function updateStatus(Request $request, Pendaftaran $pendaftaran)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['Baru', 'Proses', 'Selesai', 'Ditolak'])],
            'alasan_penolakan' => ['nullable', 'string', 'max:1000', 'required_if:status,Ditolak'],
            'catatan_petugas' => ['nullable', 'string', 'max:1000'],
        ]);

        $updateData = [
            'status' => $validated['status'],
            'alasan_penolakan' => $validated['alasan_penolakan'] ?? null,
            'catatan_petugas' => $validated['catatan_petugas'] ?? null,
        ];

        if (empty($pendaftaran->petugas) && $request->user()) {
            $updateData['petugas'] = $request->user()->name;
        }

        $previousStatus = $pendaftaran->status;
        $pendaftaran->update($updateData);
        $this->notifyCitizenOfStatus($pendaftaran, $previousStatus);

        try {
            $logStatus = $validated['status'] === 'Ditolak' ? 'Ditolak' : 'Berhasil';
            \App\Models\AktivitasPelayanan::catat(
                aktivitas: 'Pembaruan Status ' . ($pendaftaran->jenis_layanan ?? 'Pelayanan'),
                jenisLayanan: $pendaftaran->jenis_layanan ?? 'Pelayanan',
                deskripsi: 'Mengubah status permohonan ' . ($pendaftaran->nama_lengkap ?? '-') . ' menjadi ' . $validated['status'],
                pendaftaran: $pendaftaran,
                status: $logStatus,
                user: $request->user()
            );
        } catch (\Throwable $e) {}

        return redirect()
            ->route('petugas.permohonan.show', $pendaftaran)
            ->with('success', 'Status permohonan berhasil diperbarui menjadi '.$validated['status'].'.');
    }

    public function markStatusNotificationRead(Request $request, string $notification)
    {
        $statusNotification = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->where('type', StatusPermohonanNotification::class)
            ->firstOrFail();

        $statusNotification->markAsRead();

        return back();
    }
}
