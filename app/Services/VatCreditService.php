<?php

namespace App\Services;

use Config\VatCredit;

/**
 * 신용카드 등 매출세액공제 예상액(부가가치세법 제46조)과 음식점 의제매입 안내 대상(제42조).
 *
 * 사업장에 과세유형·직전 연도 공급가액이 없어 대상 여부는 판정하지 않는다.
 * 납부세액 상한도 적용하지 않으므로 결과는 "요건을 충족한다고 가정한 예상액"이다.
 */
final class VatCreditService
{
    private VatCredit $config;

    public function __construct(?VatCredit $config = null)
    {
        $this->config = $config ?? config(VatCredit::class);
    }

    /**
     * @param string $date  적용 기준일(Y-m-d)
     * @param int    $sales 카드·현금영수증 매출 합계(부가세 포함 발급금액, 원)
     *
     * @return array{sales:int, credit:int, rate_per_mille:int, limit:int, limited:bool}
     */
    public function estimateCardSales(string $date, int $sales): array
    {
        $rule   = $this->cardSalesRule($date);
        $credit = intdiv(max(0, $sales) * $rule['rate_per_mille'], 1000);

        return [
            'sales'          => $sales,
            'credit'         => min($credit, $rule['limit']),
            'rate_per_mille' => $rule['rate_per_mille'],
            'limit'          => $rule['limit'],
            'limited'        => $credit > $rule['limit'],
        ];
    }

    /**
     * 음식점 의제매입 우대율 안내를 보여줄 사업장인지.
     */
    public function showsDeemedInputNotice(?string $industryCode, string $date): bool
    {
        if ($industryCode === null || $date > $this->config->deemedInputPreferentialUntil) {
            return false;
        }

        return in_array(substr($industryCode, 0, 4), $this->config->restaurantCodePrefixes, true)
            && ! in_array($industryCode, $this->config->nonRestaurantCodes, true);
    }

    /**
     * 기준일 이전 시행일 중 가장 최근 규칙.
     *
     * @return array{rate_per_mille:int, limit:int}
     */
    private function cardSalesRule(string $date): array
    {
        $rules   = $this->config->cardSalesRules;
        $current = $rules[array_key_first($rules)];

        foreach ($rules as $from => $rule) {
            if ($from <= $date) {
                $current = $rule;
            }
        }

        return $current;
    }
}
