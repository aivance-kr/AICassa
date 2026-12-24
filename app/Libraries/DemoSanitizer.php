<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * 데모 DB 에 기본 데이터만 남긴다. 빈 DB 로 시작하므로 보통은 지울 것이 없고,
 * 다른 데이터가 섞여 들어왔을 때 회원·장부가 데모로 새지 않게 막는 안전장치다.
 * 새 테이블이 생겨도 새지 않도록, 남길 테이블만 적고 나머지는 모두 비운다.
 */
final class DemoSanitizer
{
    private const REFERENCE_TABLES = ['accounts', 'depreciation_rates', 'industry_codes', 'tax_parameters'];

    /**
     * @param BaseConnection<object, object> $db
     */
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * @return list<string> 비운 테이블
     */
    public function run(): array
    {
        $emptied = [];
        $this->db->disableForeignKeyChecks();

        try {
            foreach ($this->db->listTables() as $table) {
                $name = substr($table, strlen($this->db->getPrefix()));
                if ($name !== 'migrations' && ! in_array($name, self::REFERENCE_TABLES, true)) {
                    $this->db->table($name)->truncate();
                    $emptied[] = $name;
                }
            }
        } finally {
            $this->db->enableForeignKeyChecks();
        }

        return $emptied;
    }

    /**
     * 시더가 조용히 실패하면 빈 화면으로 열리므로 기본 데이터가 있는지 확인한다.
     *
     * @return list<string> 비어 있는 기본 데이터 테이블
     */
    public function missingReferenceData(): array
    {
        return array_values(array_filter(
            self::REFERENCE_TABLES,
            fn (string $table): bool => $this->db->table($table)->countAllResults() === 0,
        ));
    }
}
