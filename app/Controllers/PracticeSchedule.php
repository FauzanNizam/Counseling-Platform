<?php

namespace Modules\Psychologist\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class PracticeSchedule extends BaseController
{
    private function psychologistId(): ?int
    {
        if (
            !session()->get('isLoggedIn') ||
            session()->get('user_role') !== 'psychologist'
        ) {
            return null;
        }

        $id = (int) session()->get('user_id');

        return $id > 0 ? $id : null;
    }

    private function scheduleTable()
    {
        return db_connect()->table('jadwal_praktik');
    }

    private function validDays(): array
    {
        return [
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
            'Minggu'
        ];
    }

    private function validServiceTypes(): array
    {
        return ['Online', 'Pick-up'];
    }

    private function normalizeTime(string $time): ?string
    {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            return null;
        }

        return $time . ':00';
    }

    // ==========================================
    // HALAMAN UTAMA
    // ==========================================

    public function index()
    {
        $psychologistId = $this->psychologistId();

        if (!$psychologistId) {
            return redirect()->to(site_url('login'));
        }

        $schedules = $this->scheduleTable()
            ->where('id_konsultan', $psychologistId)
            ->orderBy(
                "FIELD(tipe_layanan, 'Online', 'Pick-up')",
                '',
                false
            )
            ->orderBy(
                "FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')",
                '',
                false
            )
            ->orderBy('jam_mulai', 'ASC')
            ->get()
            ->getResultArray();

        return view(
            'Modules\Psychologist\Views\practice_schedule\index',
            [
                'title' => 'Jadwal Praktik',
                'schedules' => $schedules
            ]
        );
    }

    // ==========================================
    // VALIDASI DATA JADWAL
    // ==========================================

    private function validateSchedule(): array
    {
        $hari = trim(
            (string) $this->request->getPost('hari')
        );

        $tipeLayanan = trim(
            (string) $this->request->getPost('tipe_layanan')
        );

        $jamMulai = $this->normalizeTime(
            trim((string) $this->request->getPost('jam_mulai'))
        );

        $jamSelesai = $this->normalizeTime(
            trim((string) $this->request->getPost('jam_selesai'))
        );

        $tarifInput = trim(
            (string) $this->request->getPost('tarif_per_jam')
        );

        $kuota = filter_var(
            $this->request->getPost('kuota'),
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 1,
                'max_range' => 100
            ]]
        );

        // Validasi hari
        if (!in_array($hari, $this->validDays(), true)) {
            return [null, 'Hari praktik tidak valid.'];
        }

        // Validasi kategori layanan
        if (!in_array(
            $tipeLayanan,
            $this->validServiceTypes(),
            true
        )) {
            return [null, 'Kategori layanan tidak valid.'];
        }

        // Validasi jam
        if (!$jamMulai || !$jamSelesai) {
            return [null, 'Format jam harus HH:MM.'];
        }

        if ($jamMulai >= $jamSelesai) {
            return [
                null,
                'Jam selesai harus setelah jam mulai.'
            ];
        }

        // Validasi tarif
        if (
            $tarifInput === '' ||
            !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $tarifInput)
        ) {
            return [
                null,
                'Tarif per jam harus berupa angka yang valid.'
            ];
        }

        if ((float) $tarifInput <= 0) {
            return [
                null,
                'Tarif per jam harus lebih dari Rp0.'
            ];
        }

        // Validasi kuota
        if ($kuota === false) {
            return [
                null,
                'Kuota harus antara 1 sampai 100.'
            ];
        }

        return [[
            'hari' => $hari,
            'tipe_layanan' => $tipeLayanan,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'tarif_per_jam' => number_format(
                (float) $tarifInput,
                2,
                '.',
                ''
            ),
            'kuota' => $kuota
        ], null];
    }

    // ==========================================
    // CEK BENTROK JADWAL
    // Berlaku untuk semua kategori layanan
    // ==========================================


    private function hasOverlap(
        int $psychologistId,
        array $data,
        ?int $excludeId = null
    ): bool {
        $builder = $this->scheduleTable()
            ->where('id_konsultan', $psychologistId)
            ->where('hari', $data['hari'])
            ->where('tipe_layanan', $data['tipe_layanan'])
            ->where('jam_mulai <', $data['jam_selesai'])
            ->where('jam_selesai >', $data['jam_mulai']);

        if ($excludeId !== null) {
            $builder->where('id_jadwal !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }


    // ==========================================
    // CARI JADWAL MILIK PSIKOLOG
    // ==========================================

    private function findOwned(
        int $id,
        int $psychologistId
    ): ?array {
        return $this->scheduleTable()
            ->where('id_jadwal', $id)
            ->where('id_konsultan', $psychologistId)
            ->get()
            ->getRowArray();
    }

    // ==========================================
    // CEK BOOKING AKTIF / MENDATANG
    // ==========================================

    private function hasFutureBookings(
        int $scheduleId,
        int $psychologistId
    ): bool {
        return db_connect()->table('konsultasi')
            ->where('id_jadwal', $scheduleId)
            ->where('id_konsultan', $psychologistId)
            ->whereIn('status', [
                'Menunggu Konfirmasi',
                'Dikonfirmasi',
                'Berlangsung'
            ])
            ->where('tanggal >=', date('Y-m-d'))
            ->countAllResults() > 0;
    }

    // ==========================================
    // TAMBAH JADWAL
    // ==========================================

    public function store(): RedirectResponse
    {
        $psychologistId = $this->psychologistId();

        if (!$psychologistId) {
            return redirect()->to(site_url('login'));
        }

        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('psychologist/practice-schedule')
            );
        }

        [$data, $error] = $this->validateSchedule();

        if ($error) {
            return redirect()->back()
                ->withInput()
                ->with('error', $error);
        }

        if ($this->hasOverlap($psychologistId, $data)) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Jadwal bertabrakan dengan jadwal praktik lain, termasuk kategori layanan berbeda.'
                );
        }

        $data['id_konsultan'] = $psychologistId;
        $data['is_aktif'] = 1;

        $this->scheduleTable()->insert($data);

        return redirect()->to(
            site_url('psychologist/practice-schedule')
        )->with(
            'success',
            'Jadwal ' . $data['tipe_layanan'] .
                ' berhasil ditambahkan.'
        );
    }

    // ==========================================
    // EDIT JADWAL
    // ==========================================

    public function update($id = null): RedirectResponse
    {
        $psychologistId = $this->psychologistId();
        $id = (int) $id;

        if (!$psychologistId) {
            return redirect()->to(site_url('login'));
        }

        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('psychologist/practice-schedule')
            );
        }

        $schedule = $this->findOwned($id, $psychologistId);

        if (!$schedule) {
            return redirect()->back()
                ->with('error', 'Jadwal tidak ditemukan.');
        }

        if ($this->hasFutureBookings($id, $psychologistId)) {
            return redirect()->back()->with(
                'error',
                'Jadwal memiliki konsultasi aktif atau mendatang. Perubahan tidak dapat dilakukan sebelum konsultasi tersebut ditangani.'
            );
        }

        [$data, $error] = $this->validateSchedule();

        if ($error) {
            return redirect()->back()
                ->withInput()
                ->with('error', $error);
        }

        if ($this->hasOverlap($psychologistId, $data, $id)) {
            return redirect()->back()
                ->with('error', 'Jadwal bertabrakan dengan jadwal praktik lain.');
        }

        $this->scheduleTable()
            ->where('id_jadwal', $id)
            ->where('id_konsultan', $psychologistId)
            ->update($data);

        return redirect()->to(
            site_url('psychologist/practice-schedule')
        )->with(
            'success',
            'Jadwal praktik berhasil diperbarui.'
        );
    }

    // ==========================================
    // AKTIF / NONAKTIF JADWAL
    // ==========================================

    public function toggle($id = null): RedirectResponse
    {
        $psychologistId = $this->psychologistId();
        $id = (int) $id;

        if (!$psychologistId) {
            return redirect()->to(site_url('login'));
        }

        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('psychologist/practice-schedule')
            );
        }

        $schedule = $this->findOwned($id, $psychologistId);

        if (!$schedule) {
            return redirect()->back()
                ->with('error', 'Jadwal tidak ditemukan.');
        }

        $newStatus = (int) $schedule['is_aktif'] === 1 ? 0 : 1;

        $this->scheduleTable()
            ->where('id_jadwal', $id)
            ->where('id_konsultan', $psychologistId)
            ->update([
                'is_aktif' => $newStatus
            ]);

        $message = $newStatus === 1
            ? 'Jadwal praktik berhasil diaktifkan.'
            : 'Jadwal praktik berhasil dinonaktifkan. Konsultasi yang sudah terjadwal tetap berlaku.';

        return redirect()->to(
            site_url('psychologist/practice-schedule')
        )->with('success', $message);
    }


    // ==========================================
    // HAPUS JADWAL PRAKTIK
    // ==========================================

    public function delete($id = null): RedirectResponse
    {
        $psychologistId = $this->psychologistId();
        $id = (int) $id;

        if (!$psychologistId) {
            return redirect()->to(site_url('login'));
        }

        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('psychologist/practice-schedule')
            );
        }

        // Pastikan jadwal benar-benar milik psikolog
        $schedule = $this->findOwned($id, $psychologistId);

        if (!$schedule) {
            return redirect()->back()
                ->with('error', 'Jadwal tidak ditemukan.');
        }

        // Periksa seluruh riwayat konsultasi
        $totalBookings = db_connect()->table('konsultasi')
            ->where('id_jadwal', $id)
            ->where('id_konsultan', $psychologistId)
            ->countAllResults();

        // Jangan hapus jadwal yang memiliki riwayat konsultasi
        if ($totalBookings > 0) {
            return redirect()->back()->with(
                'error',
                'Jadwal tidak dapat dihapus karena sudah memiliki riwayat konsultasi. Silakan nonaktifkan jadwal.'
            );
        }

        // Hapus jadwal
        $this->scheduleTable()
            ->where('id_jadwal', $id)
            ->where('id_konsultan', $psychologistId)
            ->delete();

        return redirect()->to(
            site_url('psychologist/practice-schedule')
        )->with(
            'success',
            'Jadwal praktik berhasil dihapus.'
        );
    }
}
