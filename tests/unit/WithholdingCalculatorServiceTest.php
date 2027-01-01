<?php

use App\Enums\WithholdingIncomeType;
use App\Exceptions\ValidationException;
use App\Services\WithholdingCalculatorService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 인적용역 사업소득 원천징수 계산 검증(소득세법 제129조, 지급일 기준 세율).
 *
 * @internal
 */
final class WithholdingCalculatorServiceTest extends CIUnitTestCase
{
    /**
     * 세율은 지급일로 갈리고, 예외 구분은 경계일 전후 모두 3.3%를 유지한다.
     */
    #[DataProvider('provideRateFollowsPaymentDate')]
    public function testRateFollowsPaymentDate(
        WithholdingIncomeType $type,
        string $paymentDate,
        int $incomeTax,
        int $localTax,
        int $netAmount,
    ): void {
        $result = (new WithholdingCalculatorService())->calculate(1_000_000, new DateTimeImmutable($paymentDate), $type);

        $this->assertSame($incomeTax, $result->incomeTax);
        $this->assertSame($localTax, $result->localIncomeTax);
        $this->assertSame($incomeTax + $localTax, $result->totalTax);
        $this->assertSame($netAmount, $result->netAmount);
    }

    /**
     * @return iterable<string, array{WithholdingIncomeType, string, int, int, int}>
     */
    public static function provideRateFollowsPaymentDate(): iterable
    {
        yield '일반 2026-12-31 지급 3.3%' => [WithholdingIncomeType::PersonalService, '2026-12-31', 30_000, 3_000, 967_000];

        yield '일반 2026-12-31 자정 직전 3.3%' => [WithholdingIncomeType::PersonalService, '2026-12-31 23:59:59', 30_000, 3_000, 967_000];

        yield '일반 2027-01-01 지급 2.2%' => [WithholdingIncomeType::PersonalService, '2027-01-01', 20_000, 2_000, 978_000];

        foreach ([WithholdingIncomeType::MedicalService, WithholdingIncomeType::InsuranceSales, WithholdingIncomeType::DoorToDoorSales] as $type) {
            yield "예외 {$type->value} 2026-12-31" => [$type, '2026-12-31', 30_000, 3_000, 967_000];

            yield "예외 {$type->value} 2027-01-01" => [$type, '2027-01-01', 30_000, 3_000, 967_000];
        }
    }

    /**
     * 소득세를 10원 미만 절사한 뒤, 그 금액의 10%를 다시 10원 미만 절사한다.
     */
    public function testTruncatesBelowTenWonAtEachStep(): void
    {
        $result = (new WithholdingCalculatorService())->calculate(
            1_234_567,
            new DateTimeImmutable('2027-01-01'),
            WithholdingIncomeType::PersonalService,
        );

        $this->assertSame(24_690, $result->incomeTax);      // 24,691.34 → 24,690
        $this->assertSame(2_460, $result->localIncomeTax);  // 2,469 → 2,460
        $this->assertSame(1_207_417, $result->netAmount);
    }

    /**
     * 의료보건용역만 소득세 1천원 미만이면 걷지 않는다(소득세법 제86조, 시행령 제149조의3).
     */
    #[DataProvider('provideSmallAmountCollection')]
    public function testSmallAmountCollection(
        WithholdingIncomeType $type,
        string $paymentDate,
        int $grossAmount,
        int $incomeTax,
        int $localTax,
        bool $notCollected,
    ): void {
        $result = (new WithholdingCalculatorService())->calculate($grossAmount, new DateTimeImmutable($paymentDate), $type);

        $this->assertSame($incomeTax, $result->incomeTax);
        $this->assertSame($localTax, $result->localIncomeTax);
        $this->assertSame($incomeTax + $localTax, $result->totalTax);
        $this->assertSame($grossAmount - $incomeTax - $localTax, $result->netAmount);
        $this->assertSame($notCollected, $result->smallAmountNotCollected);
    }

    /**
     * @return iterable<string, array{WithholdingIncomeType, string, int, int, int, bool}>
     */
    public static function provideSmallAmountCollection(): iterable
    {
        foreach (['2026-12-31', '2027-01-01'] as $date) {
            yield "의료보건 {$date} 33,333원은 999원이라 미징수" => [WithholdingIncomeType::MedicalService, $date, 33_333, 0, 0, true];

            yield "의료보건 {$date} 33,334원은 1,000원이라 징수" => [WithholdingIncomeType::MedicalService, $date, 33_334, 1_000, 100, false];

            yield "보험모집 {$date} 33,333원도 징수" => [WithholdingIncomeType::InsuranceSales, $date, 33_333, 990, 90, false];

            yield "방문판매 {$date} 33,333원도 징수" => [WithholdingIncomeType::DoorToDoorSales, $date, 33_333, 990, 90, false];
        }

        yield '일반 2026-12-31 33,333원도 징수(3%)' => [WithholdingIncomeType::PersonalService, '2026-12-31', 33_333, 990, 90, false];

        yield '일반 2027-01-01 49,999원도 징수(2%)' => [WithholdingIncomeType::PersonalService, '2027-01-01', 49_999, 990, 90, false];

        yield '일반 2027-01-01 50,000원 징수(2%)' => [WithholdingIncomeType::PersonalService, '2027-01-01', 50_000, 1_000, 100, false];
    }

    public function testRejectsNonPositiveAmount(): void
    {
        $this->expectException(ValidationException::class);

        (new WithholdingCalculatorService())->calculate(0, new DateTimeImmutable('2027-01-01'), WithholdingIncomeType::PersonalService);
    }
}
