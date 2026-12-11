<?php

namespace Modules\Client\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class Hasil extends BaseController
{
    private function clientId(): int
    {
        $session = session();
        if ($session->get('isLoggedIn') !== true || $session->get('user_role') !== 'client') {
            return 0;
        }
        return (int) $session->get('user_id');
    }

    public function index()
    {
        $clientId = $this->clientId();
        if ($clientId < 1) {
            return redirect()->to('/login');
        }

        $rows = db_connect()->table('konsultasi k')
            ->select('k.*, u.nama_lengkap AS nama_konsultan, l.catatan, l.rekomendasi, l.dibuat_at')
            ->join('users u', 'u.id_user = k.id_konsultan')
            ->join('laporan l', 'l.id_konsultasi = k.id_konsultasi')
            ->where('k.id_klien', $clientId)
            ->orderBy('k.tanggal', 'DESC')
            ->get()->getResultArray();

        return view('Modules\Client\Views\hasil\index', [
            'title' => 'Hasil Konsultasi',
            'consultations' => $rows,
        ]);
    }

    public function show($id = null)
    {
        $clientId = $this->clientId();
        $row = db_connect()->table('konsultasi k')
            ->select('k.*, u.nama_lengkap AS nama_konsultan')
            ->join('users u', 'u.id_user = k.id_konsultan')
            ->join('laporan l', 'l.id_konsultasi = k.id_konsultasi')
            ->where('k.id_konsultasi', (int) $id)
            ->where('k.id_klien', $clientId)
            ->get()->getRowArray();
        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $report = db_connect()->table('laporan')
            ->where('id_konsultasi', (int) $id)
            ->get()->getRowArray();

        return view('Modules\Client\Views\hasil\show', [
            'title' => 'Detail Hasil Konsultasi',
            'consultation' => $row,
            'report' => $report,
        ]);
    }

    public function download($id = null)
    {
        $clientId = $this->clientId();
        $consultation = db_connect()->table('konsultasi')
            ->where('id_konsultasi', (int) $id)
            ->where('id_klien', $clientId)
            ->get()->getRowArray();
        if (!$consultation) {
            throw PageNotFoundException::forPageNotFound();
        }

        $report = db_connect()->table('laporan')
            ->where('id_konsultasi', (int) $id)
            ->get()->getRowArray();
        if (!$report || empty($report['pdf_path']) || !is_file($report['pdf_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($report['pdf_path'], null)
            ->setFileName('Hasil-Konsultasi-' . (int) $id . '.pdf');
    }
}
