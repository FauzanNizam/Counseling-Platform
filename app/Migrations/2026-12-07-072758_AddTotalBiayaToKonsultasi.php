<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTotalBiayaToKonsultasi extends Migration
{
    public function up()
    {
        $this->forge->addColumn('konsultasi', [
            'total_biaya' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'null'       => true,
                'after'      => 'durasi_menit',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('konsultasi', 'total_biaya');
    }
}
