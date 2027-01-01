<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 인적용역 사업소득 원천징수 세율(소득세법 제129조).
 *
 * 적용 기준이 귀속연도가 아니라 "대가 지급일"이라 TaxRules/TaxRuleSet 과 섞지 않는다.
 * 세율 경계일은 이 파일에만 둔다. 개정 시 시행일 항목을 추가한다(기존 값 덮어쓰기 금지).
 *
 * @see \App\Services\WithholdingCalculatorService
 */
class Withholding extends BaseConfig
{
    /**
     * 기본 소득세율(%). 예외 구분은 지급일과 무관하게 이 세율을 유지한다.
     */
    public int $standardRate = 3;

    /**
     * 소액부징수 기준(원). 소득세가 이 금액 미만이면 걷지 않는다(소득세법 제86조 제1호).
     */
    public int $smallAmountThreshold = 1_000;

    /**
     * 일반 인적용역의 인하 세율: 시행일(지급일 기준, Y-m-d) => 소득세율(%).
     * 지급일 이전 시행일 중 가장 최근 값을 쓰고, 해당 항목이 없으면 기본 세율을 쓴다.
     *
     * @var array<string, int>
     */
    public array $reducedRates = [
        '2027-01-01' => 2,
    ];
}
