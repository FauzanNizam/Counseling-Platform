<?php

namespace Modules\Client\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Client\Models\JadwalPraktikModel;
use Modules\Client\Models\KonsultasiModel;
use Modules\Client\Models\KonsultanModel;
use Modules\Shared\Models\NotificationModel;

class Konsultasi extends BaseController
{
    /**
     * Menampilkan formulir booking konsultasi.
     */
    public function create($idProfil = null)
    {
        $jadwalModel = new JadwalPraktikModel();
        $konsultanModel = new KonsultanModel();

        $konsultan = null;
        $jadwal = $jadwalModel->getJadwalAktif();

        if ($idProfil !== null) {
            $konsultan = $konsultanModel->getKonsultanById(
                (int) $idProfil
            );

            if (!$konsultan) {
                throw PageNotFoundException::forPageNotFound();
            }

            $jadwal = array_values(array_filter(
                $jadwal,
                static function ($item) use ($konsultan) {
                    return (int) $item['id_konsultan']
                        === (int) $konsultan['id_user'];
                }
            ));
        }

        return view(
            'Modules\Client\Views\konsultasi\create',
            [
                'title' => 'Buat Janji Konseling',
                'jadwal' => $jadwal,
                'konsultan' => $konsultan,
            ]
        );
    }

    /**
     * Menyimpan pengajuan konsultasi.
     */

    public function store()
    {
        // ==========================================
        // 1. VALIDASI REQUEST DAN LOGIN
        // ==========================================

        if (!$this->request->is('post')) {
            throw PageNotFoundException::forPageNotFound();
        }

        $session = session();
        $idKlien = (int) $session->get('user_id');

        if (
            $idKlien < 1 ||
            $session->get('user_role') !== 'client' ||
            $session->get('isLoggedIn') !== true
        ) {
            return redirect()->to(site_url('login'));
        }

        // ==========================================
        // 2. AMBIL INPUT FORM
        // ==========================================

        $idJadwal = (int) $this->request->getPost('id_jadwal');
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        $tipeSesi = trim((string) $this->request->getPost('tipe_sesi'));

        $durasi = filter_var(
            $this->request->getPost('durasi_menit'),
            FILTER_VALIDATE_INT
        );

        $waktuMulaiInput = trim(
            (string) $this->request->getPost('waktu_mulai')
        );

        if ($idJadwal < 1) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Jadwal tidak valid.');
        }

        if (!in_array($tipeSesi, ['Online', 'Pick-up'], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kategori konseling tidak valid.');
        }

        if (!in_array($durasi, [60, 120, 180], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Durasi konsultasi tidak valid.');
        }

        // Format jam harus HH:MM.
        if (!preg_match(
            '/^([01]\d|2[0-3]):[0-5]\d$/',
            $waktuMulaiInput
        )) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Format jam mulai tidak valid.');
        }

        // Interval pemilihan jam adalah 30 menit.
        $menitMulai = (int) substr($waktuMulaiInput, 3, 2);

        if (!in_array($menitMulai, [0, 30], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Jam mulai harus menggunakan interval 30 menit.');
        }

        // ==========================================
        // 3. VALIDASI TANGGAL
        // ==========================================

        $timezone = new \DateTimeZone('Asia/Makassar');

        $now = new \DateTimeImmutable('now', $timezone);
        $today = $now->format('Y-m-d');

        $tanggalObj = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $tanggal,
            $timezone
        );

        $hariTanggal = $tanggalObj
            ? $tanggalObj->format('l')
            : '';

        $hariIndonesia = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        if (
            !$tanggalObj ||
            $tanggalObj->format('Y-m-d') !== $tanggal ||
            $tanggal < $today
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tanggal konsultasi tidak valid atau sudah berlalu.');
        }

        // ==========================================
        // 4. VALIDASI LOKASI PICK-UP
        // ==========================================

        $lokasi = [
            'titik_jemput' => null,
            'titik_tujuan' => null,
        ];

        if ($tipeSesi === 'Pick-up') {
            $titikJemput = trim(
                (string) $this->request->getPost('titik_jemput')
            );

            $titikTujuan = trim(
                (string) $this->request->getPost('titik_tujuan')
            );

            if ($titikJemput === '' || $titikTujuan === '') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Titik jemput dan tujuan wajib diisi.');
            }

            if (
                mb_strlen($titikJemput) > 500 ||
                mb_strlen($titikTujuan) > 500
            ) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Alamat maksimal 500 karakter.');
            }

            $lokasi['titik_jemput'] = $titikJemput;
            $lokasi['titik_tujuan'] = $titikTujuan;
        }

        // ==========================================
        // 5. PERSIAPAN MODEL DAN TRANSAKSI
        // ==========================================

        $jadwalModel = new JadwalPraktikModel();
        $konsultasiModel = new KonsultasiModel();

        $db = \Config\Database::connect();

        $db->transBegin();

        try {
            // Kunci baris jadwal selama proses booking.
            $jadwalTerkunci = $db->query(
                'SELECT *
             FROM jadwal_praktik
             WHERE id_jadwal = ?
             AND is_aktif = 1
             FOR UPDATE',
                [$idJadwal]
            )->getRowArray();

            if (!$jadwalTerkunci) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Jadwal praktik tidak lagi tersedia.');
            }

            // ==========================================
            // 6. VALIDASI PSIKOLOG DAN KATEGORI
            // ==========================================

            // Kunci baris akun psikolog agar booking
            // pada layanan Online dan Pick-up berjalan bergantian.
            $psikologTerkunci = $db->query(
                'SELECT id_user
     FROM users
     WHERE id_user = ?
     AND role = ?
     AND status_akun = ?
     FOR UPDATE',
                [
                    $jadwalTerkunci['id_konsultan'],
                    'konsultan',
                    'aktif'
                ]
            )->getRowArray();

            if (!$psikologTerkunci) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Akun psikolog tidak tersedia.');
            }

            if ($jadwalTerkunci['tipe_layanan'] !== $tipeSesi) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Kategori konseling tidak sesuai dengan jadwal.');
            }

            if (($hariIndonesia[$hariTanggal] ?? '') !== $jadwalTerkunci['hari']) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Tanggal tidak sesuai dengan hari praktik psikolog.');
            }

            // ==========================================
            // 7. HITUNG JAM SELESAI
            // ==========================================

            $jamPraktikMulai = $jadwalTerkunci['jam_mulai'];
            $jamPraktikSelesai = $jadwalTerkunci['jam_selesai'];

            $mulai = \DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i',
                $tanggal . ' ' . $waktuMulaiInput,
                $timezone
            );

            if (!$mulai) {
                throw new \RuntimeException('Gagal memproses waktu mulai.');
            }

            $selesai = $mulai->modify('+' . $durasi . ' minutes');

            $waktuMulai = $mulai->format('H:i:s');
            $waktuSelesai = $selesai->format('H:i:s');

            // Pastikan waktu berada dalam jam praktik.
            if (
                $waktuMulai < $jamPraktikMulai ||
                $waktuSelesai > $jamPraktikSelesai
            ) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Rentang waktu konsultasi melewati jam praktik psikolog.'
                    );
            }

            // Booking hari ini tidak boleh dimulai pada waktu yang sudah lewat.
            if (
                $tanggal === $today &&
                $mulai <= $now
            ) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Jam konsultasi sudah berlalu.');
            }

            // ==========================================
            // 8. HITUNG TOTAL BIAYA
            // ==========================================

            $tarifPerJam = $jadwalTerkunci['tarif_per_jam'];

            if (!is_numeric($tarifPerJam) || (float) $tarifPerJam < 0) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Tarif konsultasi belum tersedia.');
            }

            $totalBiaya = round(
                (float) $tarifPerJam * ($durasi / 60),
                2
            );

            // ==========================================
            // 9. VALIDASI KUOTA
            // ==========================================

            $jumlahPesanan = $db->table('konsultasi')
                ->where('id_jadwal', $idJadwal)
                ->where('tanggal', $tanggal)
                ->whereNotIn('status', ['Dibatalkan', 'Ditolak'])
                ->countAllResults();

            if ($jumlahPesanan >= (int) $jadwalTerkunci['kuota']) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Kuota konsultasi pada tanggal tersebut sudah penuh.');
            }

            // ==========================================
            // 10. CEK BENTROK WAKTU
            // ==========================================

            $bentrok = $db->table('konsultasi')
                ->where('id_konsultan', $jadwalTerkunci['id_konsultan'])
                ->where('tanggal', $tanggal)
                ->where('waktu_mulai <', $waktuSelesai)
                ->where('waktu_selesai >', $waktuMulai)
                ->whereNotIn('status', ['Dibatalkan', 'Ditolak'])
                ->countAllResults();

            if ($bentrok > 0) {
                $db->transRollback();

                return redirect()->back()
                    ->withInput()
                    ->with(
                        'error',
                        'Jam tersebut sudah dipesan. Silakan pilih jam lainnya.'
                    );
            }

            // ==========================================
            // 11. SIMPAN DATA KONSULTASI
            // ==========================================

            $data = [
                'id_klien' => $idKlien,
                'id_konsultan' => (int) $jadwalTerkunci['id_konsultan'],
                'id_jadwal' => $idJadwal,
                'tipe_sesi' => $tipeSesi,
                'tanggal' => $tanggal,
                'waktu_mulai' => $waktuMulai,
                'waktu_selesai' => $waktuSelesai,
                'durasi_menit' => $durasi,
                'total_biaya' => $totalBiaya,
                'status' => 'Menunggu Konfirmasi',
            ];

            $data = array_merge($data, $lokasi);

            $insertId = $konsultasiModel->insert($data);

            if ($insertId === false) {
                throw new \RuntimeException(
                    'Gagal menyimpan data konsultasi.'
                );
            }

            // ==========================================
            // 12. COMMIT TRANSAKSI
            // ==========================================

            if (!$db->transCommit()) {
                throw new \RuntimeException(
                    'Gagal melakukan commit transaksi.'
                );
            }
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Gagal menyimpan konsultasi: {message}',
                ['message' => $e->getMessage()]
            );

            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Terjadi kesalahan saat menyimpan pengajuan.'
                );
        }

        // Pengajuan berhasil.
        return redirect()
            ->to(site_url('client/jadwal'))
            ->with(
                'success',
                'Pengajuan janji konseling berhasil dikirim.'
            );
    }
}
