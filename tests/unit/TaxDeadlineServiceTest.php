<?php

use App\Services\TaxDeadlineService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 근로소득 간이지급명세서 마감일 계산 검증(소득세법 제164조의3, 지급월 기준).
 *
 * @internal
 */
final class TaxDeadlineServiceTest extends CIUnitTestCase
{
    /**
     * 마감은 지급한 달의 다음 달 말일이다(2월·윤년·연말 경계 포함).
     */
    #[DataProvider('provideDeadlineIsEndOfNextMonth')]
    public function testDeadlineIsEndOfNextMonth(int $year, int $month, string $expected): void
    {
        $notices = (new TaxDeadlineService())->wageStatementNotices($year, [$month]);

        $this->assertCount(1, $notices);
        $this->assertSame($month, $notices[0]['month']);
        $this->assertSame($expected, $notices[0]['deadline']);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function provideDeadlineIsEndOfNextMonth(): iterable
    {
        yield '1월 지급 → 평년 2월 말' => [2027, 1, '2027-02-28'];

        yield '1월 지급 → 윤년 2월 말' => [2028, 1, '2028-02-29'];

        yield '3월 지급 → 30일로 끝나는 달' => [2027, 3, '2027-04-30'];

        yield '11월 지급 → 같은 해 연말' => [2027, 11, '2027-12-31'];

        yield '12월 지급 → 다음 해 1월 말' => [2027, 12, '2028-01-31'];
    }

    /**
     * 유예 기한은 종전 반기 기한이고, 2028년은 원천세 반기납부 사업자만 해당한다.
     */
    #[DataProvider('provideGracePeriod')]
    public function testGracePeriod(int $year, int $month, ?string $graceUntil, bool $halfYearPayerOnly): void
    {
        $notice = (new TaxDeadlineService())->wageStatementNotices($year, [$month])[0];

        $this->assertSame($graceUntil, $notice['grace_until']);
        $this->assertSame($halfYearPayerOnly, $notice['half_year_payer_only']);
    }

    /**
     * @return iterable<string, array{int, int, string|null, bool}>
     */
    public static function provideGracePeriod(): iterable
    {
        yield '2027 상반기 마지막 달' => [2027, 6, '2027-07-31', false];

        yield '2027 하반기 첫 달' => [2027, 7, '2028-01-31', false];

        yield '2028 상반기는 반기납부자만' => [2028, 1, '2028-07-31', true];

        yield '2028 연말은 반기납부자만' => [2028, 12, '2029-01-31', true];

        yield '2029부터 유예 없음' => [2029, 1, null, false];
    }

    public function testNoMonthlyNoticeBefore2027(): void
    {
        // 2026년 지급분까지는 반기 제출이라 월별 마감을 안내하면 틀린 정보가 된다.
        $this->assertSame([], (new TaxDeadlineService())->wageStatementNotices(2026, [1, 12]));
    }

    public function testNoNoticeWithoutWageMonths(): void
    {
        $this->assertSame([], (new TaxDeadlineService())->wageStatementNotices(2027, []));
    }
}
