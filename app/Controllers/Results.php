<?php

namespace Modules\Psychologist\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SimplePdf;
use CodeIgniter\Exceptions\PageNotFoundException;

class Results extends BaseController
{
    private function psychologistId(): int
    {
        $session = session();
        if ($session->get('isLoggedIn') !== true || $session->get('user_role') !== 'psychologist') {
            return 0;
        }
        return (int) $session->get('user_id');
    }

    private function consultation(int $id): ?array
    {
        $psychologistId = $this->psychologistId();
        if ($psychologistId < 1) {
            return null;
        }

        $row = db_connect()->table('konsultasi k')
            ->select('k.*, u.nama_lengkap AS nama_klien')
            ->join('users u', 'u.id_user = k.id_klien')
            ->where('k.id_konsultasi', $id)
            ->where('k.id_konsultan', $psychologistId)
            ->get()->getRowArray();

        return $row ?: null;
    }

    private function report(int $consultationId): ?array
    {
        $row = db_connect()->table('laporan')
            ->where('id_konsultasi', $consultationId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function index()
    {
        $psychologistId = $this->psychologistId();
        if ($psychologistId < 1) {
            return redirect()->to('/login');
        }

        $rows = db_connect()->table('konsultasi k')
            ->select('k.*, u.nama_lengkap AS nama_klien, l.catatan, l.rekomendasi, l.dibuat_at')
            ->join('users u', 'u.id_user = k.id_klien')
            ->join('laporan l', 'l.id_konsultasi = k.id_konsultasi', 'left')
            ->where('k.id_konsultan', $psychologistId)
            ->where('k.status', 'Selesai')
            ->orderBy('k.tanggal', 'DESC')
            ->orderBy('k.waktu_mulai', 'DESC')
            ->get()->getResultArray();

        return view('Modules\Psychologist\Views\results\index', [
            'title' => 'Hasil Konsultasi',
            'consultations' => $rows,
        ]);
    }

    public function edit($id = null)
    {
        $consultation = $this->consultation((int) $id);
        if (!$consultation) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($consultation['status'] !== 'Selesai') {
            return redirect()->to(site_url('psychologist/consultations/' . (int) $id))
                ->with('error', 'Ringkasan hanya dapat diisi setelah konsultasi selesai.');
        }

        return view('Modules\Psychologist\Views\results\edit', [
            'title' => 'Ringkasan Hasil Konsultasi',
            'consultation' => $consultation,
            'report' => $this->report((int) $id),
        ]);
    }

    public function save($id = null)
    {
        $psychologistId = $this->psychologistId();
        $consultation = $this->consultation((int) $id);
        if ($psychologistId < 1) {
            return redirect()->to('/login');
        }
        if (!$consultation) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (!$this->request->is('post')) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($consultation['status'] !== 'Selesai') {
            return redirect()->back()->with('error', 'Ringkasan hanya dapat disimpan untuk konsultasi selesai.');
        }

        $summary = trim((string) $this->request->getPost('catatan'));
        $recommendation = trim((string) $this->request->getPost('rekomendasi'));
        if ($summary === '' || mb_strlen($summary) > 10000) {
            return redirect()->back()->withInput()->with('error', 'Ringkasan hasil wajib diisi dan maksimal 10.000 karakter.');
        }
        if (mb_strlen($recommendation) > 10000) {
            return redirect()->back()->withInput()->with('error', 'Rekomendasi maksimal 10.000 karakter.');
        }

        $pdf = (new SimplePdf())->generate('Hasil Konsultasi', [
            'Klien: ' . ($consultation['nama_klien'] ?? '-'),
            'Tanggal: ' . date('d/m/Y', strtotime($consultation['tanggal'])) ,
            'Waktu: ' . substr((string) $consultation['waktu_mulai'], 0, 5),
            '',
            'Ringkasan Hasil:',
            $summary,
            '',
            'Rekomendasi:',
            $recommendation !== '' ? $recommendation : '-',
        ]);

        $folderSetting = getenv('CLOUD_STORAGE_PATH');
        $folder = $folderSetting
            ? rtrim(str_replace('/', DIRECTORY_SEPARATOR, $folderSetting), DIRECTORY_SEPARATOR)
            : WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'hasil_konsultasi';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $fileName = 'hasil-konsultasi-' . (int) $id . '-' . time() . '.pdf';
        $absolutePath = $folder . DIRECTORY_SEPARATOR . $fileName;
        if (file_put_contents($absolutePath, $pdf) === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan hasil konsultasi ke penyimpanan.');
        }

        $db = db_connect();
        $existing = $this->report((int) $id);
        $data = [
            'id_konsultasi' => (int) $id,
            'id_konsultan' => $psychologistId,
            'catatan' => $summary,
            'rekomendasi' => $recommendation,
            'pdf_path' => $absolutePath,
        ];

        if ($existing) {
            $db->table('laporan')->where('id_laporan', (int) $existing['id_laporan'])->update($data);
        } else {
            $db->table('laporan')->insert($data);
        }

        return redirect()->to(site_url('psychologist/results/' . (int) $id))
            ->with('success', 'Ringkasan dan PDF hasil konsultasi berhasil disimpan.');
    }

    public function download($id = null)
    {
        $consultation = $this->consultation((int) $id);
        if (!$consultation) {
            throw PageNotFoundException::forPageNotFound();
        }
        $report = $this->report((int) $id);
        if (!$report || empty($report['pdf_path']) || !is_file($report['pdf_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($report['pdf_path'], null)
            ->setFileName('Hasil-Konsultasi-' . (int) $id . '.pdf');
    }
}
