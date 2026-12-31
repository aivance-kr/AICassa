<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 세법 파라미터 변경 이력(추가 전용).
 * 운영자가 언제 어떤 값을 바꿨는지 남긴다. 운영자는 DB 계정이 아니라 .env 자격증명이므로 FK 대신 아이디를 저장한다.
 */
class CreateTaxParameterChanges extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'fiscal_year' => ['type' => 'SMALLINT', 'unsigned' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 16],                 // update|create_year
            'param_key'   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true], // create_year 는 null
            'old_value'   => ['type' => 'TEXT', 'null' => true],
            'new_value'   => ['type' => 'TEXT'],                                        // create_year 는 복제 기준 연도
            'changed_by'  => ['type' => 'VARCHAR', 'constraint' => 128],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['fiscal_year', 'id'], false, false, 'idx_tax_parameter_changes_year');
        $this->forge->createTable('tax_parameter_changes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('tax_parameter_changes', true);
    }
}
