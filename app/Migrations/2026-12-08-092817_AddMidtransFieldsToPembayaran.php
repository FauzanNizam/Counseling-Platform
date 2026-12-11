<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMidtransFieldsToPembayaran extends Migration
{
    public function up()
    {
        $fields = [
            'snap_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'kode_transaksi',
            ],
            'redirect_url' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'snap_token',
            ],
            'midtrans_transaction_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'redirect_url',
            ],
            'payment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'midtrans_transaction_id',
            ],
        ];

        $this->forge->addColumn('pembayaran', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('pembayaran', [
            'snap_token',
            'redirect_url',
            'midtrans_transaction_id',
            'payment_type',
        ]);
    }
}
