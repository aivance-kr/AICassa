<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * 사업장에 창업중소기업 세액감면 관련 선택 입력(개업일·감면 대상·청년창업)을 추가한다.
 */
class AddStartupReliefToBusinesses extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('businesses', [
            'opened_on'         => ['type' => 'DATE', 'null' => true, 'after' => 'is_manufacturing'],
            'is_startup_relief' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'opened_on'],
            'is_youth_startup'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'is_startup_relief'],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('businesses', ['opened_on', 'is_startup_relief', 'is_youth_startup']);
    }
}
