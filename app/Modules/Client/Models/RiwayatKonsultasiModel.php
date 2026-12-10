<?php

namespace Modules\Client\Models;

use CodeIgniter\Model;

class RiwayatKonsultasiModel extends Model
{
    protected $table = 'konsultasi';
    protected $primaryKey = 'id_konsultasi';
    protected $returnType = 'array';

    public function getByKlien(int $idKlien): array
    {
        return $this->select(
            'konsultasi.*, 
 users.nama_lengkap AS nama_konsultan, 
 users.no_telepon AS telepon_konsultan,
 jadwal_praktik.hari, 
 jadwal_praktik.jam_mulai, 
 jadwal_praktik.jam_selesai,
 pembayaran.status_bayar'
        )
            ->join(
                'users',
                'users.id_user = konsultasi.id_konsultan'
            )
            ->join(
                'jadwal_praktik',
                'jadwal_praktik.id_jadwal = konsultasi.id_jadwal'
            )
            ->join(
                'pembayaran',
                'pembayaran.id_pembayaran = (SELECT MAX(p2.id_pembayaran) FROM pembayaran p2 WHERE p2.id_konsultasi = konsultasi.id_konsultasi)',
                'left',
                false
            )
            ->where('konsultasi.id_klien', $idKlien)
            ->orderBy('konsultasi.tanggal', 'DESC')
            ->orderBy('konsultasi.waktu_mulai', 'DESC')
            ->findAll();
    }
}
