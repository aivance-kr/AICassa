<?php

namespace App\Services;

use Config\TaxDeadline;
use DateTimeImmutable;

/**
 * 근로소득 간이지급명세서 제출 마감일 계산(소득세법 제164조의3).
 *
 * 날짜는 법정 말일 그대로 돌려준다. 말일이 토·일·공휴일이면 다음 날로 넘어가지만
 * (국세기본법 제5조) 공휴일 데이터가 없어 화면 문구로만 안내한다.
 */
final class TaxDeadlineService
{
    private TaxDeadline $config;

    public function __construct(?TaxDeadline $config = null)
    {
        $this->config = $config ?? config(TaxDeadline::class);
    }

    /**
     * 급료를 지급한 달별 마감 안내. 매월 제출 시행 전 연도는 빈 배열이다.
     *
     * @param int       $year   지급 연도
     * @param list<int> $months 급료 지출이 있는 월(1~12)
     *
     * @return list<array{month:int, deadline:string, grace_until:string|null, half_year_payer_only:bool}>
     */
    public function wageStatementNotices(int $year, array $months): array
    {
        if ($year < $this->config->monthlyWageStatementFromYear) {
            return [];
        }

        $hasGrace          = $year <= max($this->config->graceUntilYear, $this->config->halfYearPayerGraceUntilYear);
        $halfYearPayerOnly = $hasGrace && $year > $this->config->graceUntilYear;

        return array_map(fn (int $month): array => [
            'month'    => $month,
            'deadline' => $this->endOfNextMonth($year, $month),
            // 종전 반기 기한: 상반기 지급분은 7월 말, 하반기 지급분은 다음 해 1월 말
            'grace_until'          => $hasGrace ? $this->endOfNextMonth($year, $month <= 6 ? 6 : 12) : null,
            'half_year_payer_only' => $halfYearPayerOnly,
        ], $months);
    }

    /**
     * 해당 월의 다음 달 말일(Y-m-d).
     */
    private function endOfNextMonth(int $year, int $month): string
    {
        // 1일에서 출발해 1월 31일 + 1개월이 3월로 넘어가는 문제를 피한다.
        return (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))
            ->modify('last day of next month')
            ->format('Y-m-d');
    }
}
