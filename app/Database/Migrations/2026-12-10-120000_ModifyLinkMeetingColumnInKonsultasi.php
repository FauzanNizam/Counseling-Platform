<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ModifyLinkMeetingColumnInKonsultasi extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('konsultasi', [
            'link_meeting' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('konsultasi', [
            'link_meeting' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
    }
}
