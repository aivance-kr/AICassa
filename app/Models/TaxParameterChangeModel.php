<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * 세법 파라미터 변경 이력 모델. 기록과 조회만 한다.
 */
class TaxParameterChangeModel extends Model
{
    protected $table         = 'tax_parameter_changes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $updatedField  = '';

    /**
     * @var list<string>
     */
    protected $allowedFields = [
        'fiscal_year',
        'action',
        'param_key',
        'old_value',
        'new_value',
        'changed_by',
    ];

    /**
     * 특정 연도의 최근 변경 이력(최신순).
     *
     * @return list<array<string, mixed>>
     */
    public function recentForYear(int $fiscalYear, int $limit): array
    {
        return $this->where('fiscal_year', $fiscalYear)
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }
}
