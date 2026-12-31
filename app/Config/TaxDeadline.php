<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 세무 마감 안내 기준.
 *
 * 적용 기준이 귀속연도가 아니라 "지급 연도"라 TaxForm/TaxRules 와 섞지 않는다.
 *
 * @see \App\Services\TaxDeadlineService
 */
class TaxDeadline extends BaseConfig
{
    /**
     * 근로소득 간이지급명세서를 매월 제출하는 첫 지급 연도(소득세법 제164조의3). 종전은 반기 1회.
     */
    public int $monthlyWageStatementFromYear = 2027;

    /**
     * 종전 반기 기한까지 내면 가산세가 없는 마지막 지급 연도(모든 사업자).
     */
    public int $graceUntilYear = 2027;

    /**
     * 같은 유예를 원천세 반기납부 사업자에게 적용하는 마지막 지급 연도.
     */
    public int $halfYearPayerGraceUntilYear = 2028;
}
