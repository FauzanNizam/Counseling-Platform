<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddConsultationResultToReports extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('pdf_path', 'laporan')) {
            $this->forge->addColumn('laporan', [
                'pdf_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'rekomendasi',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('pdf_path', 'laporan')) {
            $this->forge->dropColumn('laporan', 'pdf_path');
        }
    }
}
