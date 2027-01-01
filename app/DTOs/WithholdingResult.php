<?php

namespace App\DTOs;

/**
 * 원천징수 계산 결과(값 객체). 금액 단위는 원.
 */
final readonly class WithholdingResult
{
    /**
     * @param int  $grossAmount             총지급액(장부에 기록할 비용)
     * @param int  $incomeTaxRate           적용 소득세율(%)
     * @param int  $incomeTax               소득세
     * @param int  $localIncomeTax          지방소득세
     * @param int  $totalTax                원천징수 합계
     * @param int  $netAmount               실지급액
     * @param bool $smallAmountNotCollected 소액부징수로 세액을 걷지 않는지 여부
     */
    public function __construct(
        public int $grossAmount,
        public int $incomeTaxRate,
        public int $incomeTax,
        public int $localIncomeTax,
        public int $totalTax,
        public int $netAmount,
        public bool $smallAmountNotCollected,
    ) {
    }

    /**
     * @return array<string, bool|int>
     */
    public function toArray(): array
    {
        return [
            'gross_amount'               => $this->grossAmount,
            'income_tax_rate'            => $this->incomeTaxRate,
            'income_tax'                 => $this->incomeTax,
            'local_income_tax'           => $this->localIncomeTax,
            'total_tax'                  => $this->totalTax,
            'net_amount'                 => $this->netAmount,
            'small_amount_not_collected' => $this->smallAmountNotCollected,
        ];
    }
}
