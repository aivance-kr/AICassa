<?php

namespace App\Services;

use App\DTOs\WithholdingResult;
use App\Enums\WithholdingIncomeType;
use App\Exceptions\ValidationException;
use Config\Withholding;
use DateTimeInterface;

/**
 * 인적용역 사업소득 원천징수 계산(결정적 계산만, 저장하지 않는다).
 *
 * 절사 근거:
 *  - 소득세: 국고금 관리법 제47조 제1항 — 10원 미만 끝수는 계산하지 않는다.
 *  - 지방소득세: 지방세법 제103조의13 — "원천징수하는 소득세"의 10%이므로 절사된 소득세가
 *    기준이다. 10원 미만 절사는 지방회계법 제55조를 따른다.
 *  - 소득세법 시행규칙 별지 제23호서식 계열의 작성방법도 소득세·지방소득세란의 원 단위 이하를
 *    버리도록 안내한다. 거주자 사업소득 서식에는 이 문구가 따로 없어 위 법령을 근거로 삼는다.
 *
 * 소액부징수(소득세법 제86조 제1호, 1천원 미만)는 의료보건용역에만 적용한다. 그 밖의 인적용역은
 * 시행령 제149조의3의 예외라 적은 금액도 계산된 세액을 그대로 보여준다.
 */
final class WithholdingCalculatorService
{
    private Withholding $config;

    public function __construct(?Withholding $config = null)
    {
        $this->config = $config ?? config(Withholding::class);
    }

    /**
     * @param int               $grossAmount 총지급액(원)
     * @param DateTimeInterface $paymentDate 대가 지급일(용역 제공일이 아니다)
     *
     * @throws ValidationException 총지급액이 0 이하일 때
     */
    public function calculate(
        int $grossAmount,
        DateTimeInterface $paymentDate,
        WithholdingIncomeType $type,
    ): WithholdingResult {
        if ($grossAmount <= 0) {
            throw new ValidationException(['amount' => '총지급액은 0보다 커야 합니다.']);
        }

        $rate = $this->incomeTaxRate($paymentDate, $type);

        // 부동소수 오차를 피하려고 정수 연산으로 10원 미만을 버린다.
        $incomeTax = intdiv($grossAmount * $rate, 1000) * 10;

        $smallAmountNotCollected = $type->appliesSmallAmountExemption()
            && $incomeTax < $this->config->smallAmountThreshold;
        if ($smallAmountNotCollected) {
            $incomeTax = 0;
        }

        $localIncomeTax = intdiv($incomeTax, 100) * 10;
        $totalTax       = $incomeTax + $localIncomeTax;

        return new WithholdingResult(
            $grossAmount,
            $rate,
            $incomeTax,
            $localIncomeTax,
            $totalTax,
            $grossAmount - $totalTax,
            $smallAmountNotCollected,
        );
    }

    /**
     * 지급일과 구분에 맞는 소득세율(%).
     */
    private function incomeTaxRate(DateTimeInterface $paymentDate, WithholdingIncomeType $type): int
    {
        $rate = $this->config->standardRate;
        if ($type->keepsStandardRate()) {
            return $rate;
        }

        $date  = $paymentDate->format('Y-m-d');
        $rates = $this->config->reducedRates;
        ksort($rates);

        foreach ($rates as $effectiveFrom => $reducedRate) {
            if ($effectiveFrom <= $date) {
                $rate = $reducedRate;
            }
        }

        return $rate;
    }
}
