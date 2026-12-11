<?php

namespace Modules\Client\Controllers;

use App\Controllers\BaseController;
use Modules\Client\Models\KonsultasiModel;
use Modules\Client\Models\PembayaranModel;
use App\Libraries\MidtransService;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class Pembayaran extends BaseController
{
    public function index($idKonsultasi = null)
    {
        $idKlien = (int) session()->get('user_id');

        if ($idKlien < 1 || session()->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        if (!is_numeric($idKonsultasi) || (int) $idKonsultasi < 1) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'ID konsultasi tidak valid.');
        }

        $konsultasiModel = new KonsultasiModel();
        $pembayaranModel = new PembayaranModel();

        $konsultasi = $konsultasiModel
            ->where('id_konsultasi', (int) $idKonsultasi)
            ->where('id_klien', $idKlien)
            ->first();

        if (!$konsultasi) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Data konsultasi tidak ditemukan.');
        }

        if ($konsultasi['status'] !== 'Dikonfirmasi') {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Pembayaran hanya tersedia untuk konsultasi yang sudah dikonfirmasi.');
        }

        $jumlah = (float) ($konsultasi['total_biaya'] ?? 0);

        if ($jumlah === null) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Tipe sesi konsultasi tidak valid.');
        }

        $pembayaran = $pembayaranModel
            ->where('id_konsultasi', (int) $idKonsultasi)
            ->first();

        return view('Modules\Client\Views\pembayaran\index', [
            'konsultasi' => $konsultasi,
            'pembayaran' => $pembayaran,
            'jumlah'     => $jumlah,
        ]);
    }

    public function proses($idKonsultasi = null)
    {
        $idKlien = (int) session()->get('user_id');

        if ($idKlien < 1 || session()->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        if (!is_numeric($idKonsultasi) || (int) $idKonsultasi < 1) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'ID konsultasi tidak valid.');
        }

        $idKonsultasi = (int) $idKonsultasi;

        $konsultasiModel = new KonsultasiModel();
        $pembayaranModel = new PembayaranModel();

        $konsultasi = $konsultasiModel
            ->where('id_konsultasi', $idKonsultasi)
            ->where('id_klien', $idKlien)
            ->first();

        if (!$konsultasi || $konsultasi['status'] !== 'Dikonfirmasi') {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Konsultasi tidak tersedia untuk pembayaran.');
        }

        $jumlah = match ($konsultasi['tipe_sesi']) {
            'Online'  => 50000,
            'Pick-up' => 150000,
            default   => null,
        };

        if ($jumlah === null) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Tipe sesi konsultasi tidak valid.');
        }

        $metode = $this->request->getPost('metode');

        $metodeValid = [
            'GoPay',
            'OVO',
            'Transfer Bank',
            'Virtual Account',
        ];

        if (!in_array($metode, $metodeValid, true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Metode pembayaran tidak valid.');
        }

        $pembayaranLama = $pembayaranModel
            ->where('id_konsultasi', $idKonsultasi)
            ->first();

        if ($pembayaranLama) {
            return redirect()->to(
                site_url('client/pembayaran/' . $idKonsultasi)
            )->with('error', 'Data pembayaran untuk konsultasi ini sudah tersedia.');
        }

        $kodeTransaksi = 'PAY-' . $idKonsultasi . '-' . strtoupper(bin2hex(random_bytes(4)));

        $berhasil = $pembayaranModel->insert([
            'id_konsultasi' => $idKonsultasi,
            'metode'        => $metode,
            'jumlah'        => $jumlah,
            'status_bayar'  => 'Pending',
            'kode_transaksi' => $kodeTransaksi,
        ]);

        if (!$berhasil) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Data pembayaran gagal disimpan.');
        }

        return redirect()->to(
            site_url('client/pembayaran/' . $idKonsultasi)
        )->with('success', 'Data pembayaran berhasil dibuat. Silakan lanjutkan pembayaran sesuai instruksi.');
    }


    public function buatTransaksi($idKonsultasi = null)
    {
        $idKlien = (int) session()->get('user_id');

        if ($idKlien < 1 || session()->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        if (!is_numeric($idKonsultasi) || (int) $idKonsultasi < 1) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'ID konsultasi tidak valid.');
        }

        $idKonsultasi = (int) $idKonsultasi;

        $konsultasiModel = new KonsultasiModel();
        $pembayaranModel = new PembayaranModel();

        // Ambil konsultasi milik klien yang sedang login.
        $konsultasi = $konsultasiModel
            ->where('id_konsultasi', $idKonsultasi)
            ->where('id_klien', $idKlien)
            ->first();

        if (!$konsultasi || $konsultasi['status'] !== 'Dikonfirmasi') {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Konsultasi tidak tersedia untuk pembayaran.');
        }

        // Gunakan total biaya hasil perhitungan booking.
        $jumlah = (int) round((float) $konsultasi['total_biaya']);

        if ($jumlah < 1) {
            return redirect()->back()
                ->with('error', 'Total biaya konsultasi tidak valid.');
        }

        // Periksa pembayaran yang sudah ada.
        $pembayaran = $pembayaranModel
            ->where('id_konsultasi', $idKonsultasi)
            ->first();

        if ($pembayaran && $pembayaran['status_bayar'] !== 'Pending') {
            return redirect()->to(site_url('client/pembayaran/' . $idKonsultasi))
                ->with('error', 'Pembayaran sudah diproses dan tidak dapat dibuat ulang.');
        }

        // Jika token masih tersedia, gunakan transaksi sebelumnya.
        if (
            $pembayaran &&
            !empty($pembayaran['snap_token']) &&
            !empty($pembayaran['redirect_url'])
        ) {
            return redirect()->to($pembayaran['redirect_url']);
        }

        // Buat kode transaksi jika belum tersedia.
        if (!$pembayaran) {
            $kodeTransaksi = 'PAY-' . $idKonsultasi . '-'
                . strtoupper(bin2hex(random_bytes(4)));

            $berhasil = $pembayaranModel->insert([
                'id_konsultasi' => $idKonsultasi,
                'jumlah'        => $jumlah,
                'status_bayar'  => 'Pending',
                'kode_transaksi' => $kodeTransaksi,
            ]);

            if (!$berhasil) {
                return redirect()->back()
                    ->with('error', 'Data pembayaran gagal dibuat.');
            }

            $pembayaran = $pembayaranModel
                ->where('id_konsultasi', $idKonsultasi)
                ->first();
        } else {
            // Pastikan nominal mengikuti total biaya konsultasi.
            $pembayaranModel->update(
                $pembayaran['id_pembayaran'],
                ['jumlah' => $jumlah]
            );
        }

        try {
            // Inisialisasi konfigurasi Midtrans.
            new MidtransService();

            $params = [
                'transaction_details' => [
                    'order_id'     => $pembayaran['kode_transaksi'],
                    'gross_amount' => $jumlah,
                ],
                'item_details' => [
                    [
                        'id'       => 'KONSULTASI-' . $idKonsultasi,
                        'price'    => $jumlah,
                        'quantity' => 1,
                        'name'     => 'Layanan Konsultasi',
                    ],
                ],
            ];

            // Buat transaksi Snap.
            $snap = Snap::createTransaction($params);

            if (empty($snap->token) || empty($snap->redirect_url)) {
                throw new \RuntimeException('Respons transaksi Midtrans tidak lengkap.');
            }

            // Simpan token dan URL pembayaran.
            $berhasil = $pembayaranModel->update(
                $pembayaran['id_pembayaran'],
                [
                    'snap_token'  => $snap->token,
                    'redirect_url' => $snap->redirect_url,
                ]
            );

            if (!$berhasil) {
                throw new \RuntimeException('Data transaksi gagal disimpan.');
            }

            // Arahkan klien ke halaman pembayaran Midtrans.
            return redirect()->to($snap->redirect_url);
        } catch (Throwable $e) {
            log_message(
                'error',
                'Midtrans Snap Error: ' . $e->getMessage()
            );

            return redirect()->to(site_url('client/pembayaran/' . $idKonsultasi))
                ->with('error', 'Gagal membuat transaksi pembayaran. Silakan coba kembali.');
        }
    }


    public function uploadBukti($idKonsultasi = null)
    {
        $idKlien = (int) session()->get('user_id');

        if ($idKlien < 1 || session()->get('user_role') !== 'client') {
            return redirect()->to(site_url('login'));
        }

        if (!is_numeric($idKonsultasi) || (int) $idKonsultasi < 1) {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'ID konsultasi tidak valid.');
        }

        $idKonsultasi = (int) $idKonsultasi;

        $konsultasiModel = new KonsultasiModel();
        $pembayaranModel = new PembayaranModel();

        $konsultasi = $konsultasiModel
            ->where('id_konsultasi', $idKonsultasi)
            ->where('id_klien', $idKlien)
            ->first();

        if (!$konsultasi || $konsultasi['status'] !== 'Dikonfirmasi') {
            return redirect()->to(site_url('client/jadwal'))
                ->with('error', 'Konsultasi tidak tersedia.');
        }

        $pembayaran = $pembayaranModel
            ->where('id_konsultasi', $idKonsultasi)
            ->first();

        if (!$pembayaran || $pembayaran['status_bayar'] !== 'Pending') {
            return redirect()->to(
                site_url('client/pembayaran/' . $idKonsultasi)
            )->with('error', 'Pembayaran tidak tersedia untuk unggah bukti.');
        }

        $file = $this->request->getFile('bukti_bayar');

        if (!$file || !$file->isValid()) {
            return redirect()->back()
                ->with('error', 'Pilih file bukti pembayaran yang valid.');
        }

        $validasi = [
            'bukti_bayar' => [
                'label' => 'Bukti pembayaran',
                'rules' => [
                    'uploaded[bukti_bayar]',
                    'max_size[bukti_bayar,2048]',
                    'is_image[bukti_bayar]',
                    'mime_in[bukti_bayar,image/jpg,image/jpeg,image/png,image/webp]',
                ],
            ],
        ];

        if (!$this->validate($validasi)) {
            return redirect()->back()
                ->with('error', $this->validator->getError('bukti_bayar'));
        }

        $folder = WRITEPATH . 'uploads/bukti_pembayaran';

        if (!is_dir($folder) && !mkdir($folder, 0750, true)) {
            return redirect()->back()
                ->with('error', 'Folder penyimpanan bukti tidak dapat dibuat.');
        }

        $namaFile = $file->getRandomName();

        if (!$file->move($folder, $namaFile)) {
            return redirect()->back()
                ->with('error', 'Bukti pembayaran gagal diunggah.');
        }

        $berhasil = $pembayaranModel->update(
            $pembayaran['id_pembayaran'],
            ['bukti_bayar' => $namaFile]
        );

        if (!$berhasil) {
            if (is_file($folder . DIRECTORY_SEPARATOR . $namaFile)) {
                unlink($folder . DIRECTORY_SEPARATOR . $namaFile);
            }

            return redirect()->back()
                ->with('error', 'Data bukti pembayaran gagal disimpan.');
        }

        return redirect()->to(
            site_url('client/pembayaran/' . $idKonsultasi)
        )->with(
            'success',
            'Bukti pembayaran berhasil diunggah. Status tetap Pending sampai diverifikasi admin.'
        );
    }



    public function notification()
    {
        try {
            // Inisialisasi konfigurasi Midtrans.
            new MidtransService();

            $payload = json_decode(
                $this->request->getBody(),
                true
            );

            if (!is_array($payload)) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON(['message' => 'Invalid payload']);
            }

            $orderId = $payload['order_id'] ?? '';
            $statusCode = $payload['status_code'] ?? '';
            $grossAmount = $payload['gross_amount'] ?? '';
            $signatureKey = $payload['signature_key'] ?? '';

            // Pastikan data wajib notifikasi tersedia.
            if (
                empty($orderId) ||
                empty($statusCode) ||
                empty($grossAmount) ||
                empty($signatureKey)
            ) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON(['message' => 'Missing required notification data']);
            }

            // Pastikan nominal pembayaran berupa angka positif.
            if (!is_numeric($grossAmount) || (float) $grossAmount <= 0) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON(['message' => 'Invalid gross amount']);
            }

            // Verifikasi signature dari Midtrans.
            $midtransConfig = config('Midtrans');

            $expectedSignature = hash(
                'sha512',
                $orderId . $statusCode . $grossAmount
                    . $midtransConfig->signatureKey
            );

            if (!hash_equals($expectedSignature, $signatureKey)) {
                return $this->response
                    ->setStatusCode(403)
                    ->setJSON(['message' => 'Invalid signature']);
            }

            // Verifikasi status transaksi langsung ke Midtrans.
            $statusResponse = (object) Transaction::status($orderId);

            // Pastikan respons Status API sesuai dengan transaksi.
            if (
                (string) ($statusResponse->status_code ?? '') !== '200' ||
                ($statusResponse->order_id ?? '') !== $orderId ||
                !isset($statusResponse->gross_amount) ||
                (float) $statusResponse->gross_amount !== (float) $grossAmount
            ) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON(['message' => 'Status verification failed']);
            }

            $pembayaranModel = new PembayaranModel();

            $pembayaran = $pembayaranModel
                ->where('kode_transaksi', $orderId)
                ->first();

            if (!$pembayaran) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON(['message' => 'Transaction not found']);
            }

            // Pastikan nominal sesuai dengan transaksi.
            if ((float) $pembayaran['jumlah'] !== (float) $grossAmount) {
                return $this->response
                    ->setStatusCode(400)
                    ->setJSON(['message' => 'Amount mismatch']);
            }

            // Ambil status dari Status API Midtrans.
            $transactionStatus = $statusResponse->transaction_status ?? '';
            $fraudStatus = $statusResponse->fraud_status ?? '';

            $statusBayar = match ($transactionStatus) {
                'settlement' => 'Sukses',
                'capture'    => $fraudStatus === 'accept' ? 'Sukses' : null,
                'pending'    => 'Pending',
                'deny', 'cancel', 'expire' => 'Gagal',
                'refund'     => 'Refund',
                default      => null,
            };

            // Abaikan status yang tidak valid.
            if ($statusBayar === null) {
                return $this->response->setJSON([
                    'message' => 'Status ignored',
                ]);
            }

            // Lindungi pembayaran yang sudah sukses.
            // Hanya status Refund yang boleh mengubahnya.
            if ($pembayaran['status_bayar'] === 'Sukses') {
                if ($statusBayar !== 'Refund') {
                    return $this->response->setJSON([
                        'message' => 'Transaction already settled',
                    ]);
                }
            }

            // Lindungi transaksi yang sudah direfund.
            if ($pembayaran['status_bayar'] === 'Refund') {
                return $this->response->setJSON([
                    'message' => 'Transaction already refunded',
                ]);
            }

            // Cegah transaksi Gagal kembali menjadi Pending.
            if (
                $pembayaran['status_bayar'] === 'Gagal' &&
                $statusBayar === 'Pending'
            ) {
                return $this->response->setJSON([
                    'message' => 'Transaction already failed',
                ]);
            }

            // Siapkan data pembaruan pembayaran.
            $dataUpdate = [
                'status_bayar' => $statusBayar,
                'midtrans_transaction_id' =>
                $statusResponse->transaction_id ?? null,
                'payment_type' => $statusResponse->payment_type ?? null,
            ];

            if ($statusBayar === 'Sukses') {
                $dataUpdate['tanggal_bayar'] = date('Y-m-d H:i:s');
            }

            $berhasil = $pembayaranModel->update(
                $pembayaran['id_pembayaran'],
                $dataUpdate
            );

            if (!$berhasil) {
                throw new \RuntimeException(
                    'Gagal memperbarui status pembayaran di database.'
                );
            }

            return $this->response->setJSON([
                'message' => 'Notification processed',
            ]);
        } catch (Throwable $e) {
            log_message(
                'error',
                'Midtrans Notification Error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(500)
                ->setJSON(['message' => 'Internal server error']);
        }
    }
}
