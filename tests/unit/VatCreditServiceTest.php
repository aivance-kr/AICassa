<?php

use App\Services\VatCreditService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 신용카드 등 매출세액공제 예상액·의제매입 안내 대상 검증(부가가치세법 제46조·제42조).
 *
 * @internal
 */
final class VatCreditServiceTest extends CIUnitTestCase
{
    #[DataProvider('provideEstimatesCardSalesCredit')]
    public function testEstimatesCardSalesCredit(string $date, int $sales, int $credit, int $limit, bool $limited): void
    {
        $result = (new VatCreditService())->estimateCardSales($date, $sales);

        $this->assertSame($sales, $result['sales']);
        $this->assertSame($credit, $result['credit']);
        $this->assertSame($limit, $result['limit']);
        $this->assertSame($limited, $result['limited']);
    }

    /**
     * @return iterable<string, array{string, int, int, int, bool}>
     */
    public static function provideEstimatesCardSalesCredit(): iterable
    {
        yield '2027-12-31 은 1.3%' => ['2027-12-31', 100_000_000, 1_300_000, 10_000_000, false];

        yield '2028-01-01 은 1.0%' => ['2028-01-01', 100_000_000, 1_000_000, 5_000_000, false];

        yield '원 단위 미만 절사' => ['2027-12-31', 999, 12, 10_000_000, false];

        yield '2027년 한도와 같으면 초과 아님' => ['2027-12-31', 769_230_770, 10_000_000, 10_000_000, false];

        yield '2027년 한도 초과' => ['2027-12-31', 900_000_000, 10_000_000, 10_000_000, true];

        yield '2028년 한도 초과' => ['2028-01-01', 900_000_000, 5_000_000, 5_000_000, true];

        yield '취소가 더 많으면 0' => ['2027-12-31', -110_000, 0, 10_000_000, false];
    }

    #[DataProvider('provideDeemedInputNoticeTarget')]
    public function testDeemedInputNoticeTarget(?string $industryCode, string $date, bool $expected): void
    {
        $this->assertSame($expected, (new VatCreditService())->showsDeemedInputNotice($industryCode, $date));
    }

    /**
     * @return iterable<string, array{string|null, string, bool}>
     */
    public static function provideDeemedInputNoticeTarget(): iterable
    {
        yield '한식 음식점' => ['552101', '2027-12-31', true];

        yield '커피 전문점' => ['552303', '2027-12-31', true];

        yield '제과점은 별도 공제율' => ['552301', '2027-12-31', false];

        yield '유흥주점' => ['552201', '2027-12-31', false];

        yield '숙박업' => ['551001', '2027-12-31', false];

        yield '업종 미입력' => [null, '2027-12-31', false];

        yield '우대율 마지막 날' => ['552101', '2028-12-31', true];

        yield '우대율 종료 후' => ['552101', '2029-01-01', false];
    }
}
