<?php

namespace Modules\Client\Controllers;

use App\Controllers\BaseController;
use Modules\Client\Models\RiwayatKonsultasiModel;
use Modules\Shared\Models\NotificationModel;

class Jadwal extends BaseController
{
    public function index()
    {
        $session = session();
        $idKlien = (int) $session->get('user_id');

        if ($idKlien < 1 || $session->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        $model = new RiwayatKonsultasiModel();
        $rows  = $model->getByKlien($idKlien);

        $konsultasi = array_map(function (array $item): array {
            $statusBayar       = (string) ($item['status_bayar'] ?? '');
            $isPaymentVerified = ($statusBayar === 'Sukses');
            $isOnline          = (($item['tipe_sesi'] ?? '') === 'Online');
            $isActiveSession   = in_array(
                (string) ($item['status'] ?? ''),
                ['Dikonfirmasi', 'Berlangsung'],
                true
            );

            $platform        = trim((string) ($item['platform'] ?? ''));
            $rawLink         = trim((string) ($item['link_meeting'] ?? ''));
            $hasValidMeeting = $this->isValidMeetingLink($platform, $rawLink);
            $canViewMeeting  = $isOnline && $isActiveSession && $isPaymentVerified && $hasValidMeeting;

            $item['pembayaran_terverifikasi'] = $isPaymentVerified;
            $item['meeting_visible']          = $canViewMeeting;
            $item['meeting_platform']         = $canViewMeeting ? $platform : null;
            $item['meeting_url']              = $canViewMeeting ? $rawLink : null;

            if (!$canViewMeeting) {
                $item['link_meeting'] = null;
                $item['platform']     = null;
            }

            return $item;
        }, $rows);

        return view('Modules\Client\Views\jadwal\index', [
            'title'      => 'Jadwal Saya',
            'konsultasi' => $konsultasi,
        ]);
    }

    private function isValidMeetingLink(string $platform, string $url): bool
    {
        if (!in_array($platform, ['Google Meet', 'Zoom'], true)) {
            return false;
        }

        if ($url === '' || strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host   = strtolower($parts['host'] ?? '');

        if ($scheme !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if ($platform === 'Google Meet') {
            return $host === 'meet.google.com';
        }

        return $host === 'zoom.us' || str_ends_with($host, '.zoom.us');
    }

    public function batalkan($id = null)
    {
        $session = session();
        $idKlien = (int) $session->get('user_id');

        if ($idKlien < 1 || $session->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        if (!is_numeric($id) || (int) $id < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();

        $pengajuan = $db->table('konsultasi')
            ->where('id_konsultasi', (int) $id)
            ->where('id_klien', $idKlien)
            ->get()
            ->getRowArray();

        if (!$pengajuan) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($pengajuan['status'] !== 'Menunggu Konfirmasi') {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Pengajuan ini tidak dapat dibatalkan karena statusnya sudah berubah.');
        }

        $db->table('konsultasi')
            ->where('id_konsultasi', (int) $id)
            ->where('id_klien', $idKlien)
            ->where('status', 'Menunggu Konfirmasi')
            ->update(['status' => 'Dibatalkan']);

        if ($db->affectedRows() !== 1) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Pembatalan gagal. Silakan muat ulang halaman dan coba lagi.');
        }

        (new NotificationModel())->notify(
            (int) $pengajuan['id_konsultan'],
            'Booking dibatalkan klien',
            'Klien membatalkan konsultasi tanggal ' . $pengajuan['tanggal'] . '.',
            'psychologist/consultations'
        );

        return redirect()->to(site_url('client/jadwal'))
            ->with('success', 'Pengajuan konseling berhasil dibatalkan.');
    }
}
