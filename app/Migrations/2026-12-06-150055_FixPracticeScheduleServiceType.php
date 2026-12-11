<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixPracticeScheduleServiceType extends Migration
{
    public function up()
    {
        $db = \Config\Database::connect();

        // 1. Tambahkan kolom jika belum tersedia.
        if (!$db->fieldExists('tipe_layanan', 'jadwal_praktik')) {
            $this->forge->addColumn('jadwal_praktik', [
                'tipe_layanan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'Online',
                    'null'       => false,
                    'after'      => 'id_konsultan',
                ],
            ]);
        }

        if (!$db->fieldExists('tarif_per_jam', 'jadwal_praktik')) {
            $this->forge->addColumn('jadwal_praktik', [
                'tarif_per_jam' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'jam_selesai',
                ],
            ]);
        }

        // 2. Buat tabel pemetaan jadwal.
        if (!$db->tableExists('jadwal_praktik_migration_map')) {

            $this->forge->addField([
                'id_jadwal_online' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                ],
                'id_jadwal_pickup' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                ],
            ]);

            $this->forge->addKey('id_jadwal_online', true);
            $this->forge->addUniqueKey('id_jadwal_pickup');

            $this->forge->createTable(
                'jadwal_praktik_migration_map'
            );
        }

        // 3. Ambil jadwal yang belum memiliki kategori Pick-up.
        $jadwals = $db->table('jadwal_praktik')
            ->where('tipe_layanan', 'Online')
            ->get()
            ->getResultArray();

        // 4. Gandakan jadwal dan pindahkan booking lama.
        $db->transBegin();

        try {
            foreach ($jadwals as $jadwal) {

                // Hindari duplikasi jika pemetaan sudah ada.
                $existing = $db->table('jadwal_praktik_migration_map')
                    ->where('id_jadwal_online', $jadwal['id_jadwal'])
                    ->countAllResults();

                if ($existing > 0) {
                    continue;
                }

                $pickup = [
                    'id_konsultan' => $jadwal['id_konsultan'],
                    'hari'         => $jadwal['hari'],
                    'jam_mulai'    => $jadwal['jam_mulai'],
                    'jam_selesai'  => $jadwal['jam_selesai'],
                    'kuota'        => $jadwal['kuota'],
                    'is_aktif'     => $jadwal['is_aktif'],
                    'tipe_layanan' => 'Pick-up',
                    'tarif_per_jam'=> null,
                ];

                $db->table('jadwal_praktik')->insert($pickup);

                $idPickup = $db->insertID();

                if (!$idPickup) {
                    throw new \RuntimeException(
                        'Gagal membuat jadwal Pick-up.'
                    );
                }

                $db->table('jadwal_praktik_migration_map')->insert([
                    'id_jadwal_online' => $jadwal['id_jadwal'],
                    'id_jadwal_pickup' => $idPickup,
                ]);

                // Pindahkan booking Pick-up lama.
                $db->table('konsultasi')
                    ->where('id_jadwal', $jadwal['id_jadwal'])
                    ->where('tipe_sesi', 'Pick-up')
                    ->update([
                        'id_jadwal' => $idPickup,
                    ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            $db->transCommit();

        } catch (\Throwable $e) {

            $db->transRollback();

            throw $e;
        }
    }

    public function down()
    {
        $db = \Config\Database::connect();

        // Kembalikan booking ke jadwal sebelumnya.
        if ($db->tableExists('jadwal_praktik_migration_map')) {

            $maps = $db->table('jadwal_praktik_migration_map')
                ->get()
                ->getResultArray();

            $db->transBegin();

            try {
                foreach ($maps as $map) {

                    $db->table('konsultasi')
                        ->where('id_jadwal', $map['id_jadwal_pickup'])
                        ->where('tipe_sesi', 'Pick-up')
                        ->update([
                            'id_jadwal' => $map['id_jadwal_online'],
                        ]);

                    $db->table('jadwal_praktik')
                        ->where('id_jadwal', $map['id_jadwal_pickup'])
                        ->delete();
                }

                $db->transCommit();

            } catch (\Throwable $e) {

                $db->transRollback();

                throw $e;
            }

            $this->forge->dropTable(
                'jadwal_praktik_migration_map',
                true
            );
        }

        // Hapus kolom tambahan.
        if ($db->fieldExists('tipe_layanan', 'jadwal_praktik')) {
            $this->forge->dropColumn(
                'jadwal_praktik',
                'tipe_layanan'
            );
        }

        if ($db->fieldExists('tarif_per_jam', 'jadwal_praktik')) {
            $this->forge->dropColumn(
                'jadwal_praktik',
                'tarif_per_jam'
            );
        }
    }
}
