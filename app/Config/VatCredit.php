<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * 신용카드 등 매출세액공제(부가가치세법 제46조)·음식점 의제매입 우대율(제42조) 기준.
 *
 * 경계일은 이 파일에만 둔다. 개정 시 시행일 항목을 추가한다(기존 값 덮어쓰기 금지).
 *
 * @see \App\Services\VatCreditService
 */
class VatCredit extends BaseConfig
{
    /**
     * 시행일(Y-m-d) => 공제율(천분율)·연 한도(원). 시행일 오름차순으로 둔다.
     * 2028년 복귀는 현행법 기준이다. 특례가 다시 연장되면 2028-01-01 항목의 시행일을 늦춘다.
     *
     * @var array<string, array{rate_per_mille:int, limit:int}>
     */
    public array $cardSalesRules = [
        '0000-01-01' => ['rate_per_mille' => 13, 'limit' => 10_000_000],
        '2028-01-01' => ['rate_per_mille' => 10, 'limit' => 5_000_000],
    ];

    /**
     * 음식점 의제매입 9/109 우대율의 마지막 적용일.
     */
    public string $deemedInputPreferentialUntil = '2028-12-31';

    /**
     * 음식점으로 보는 주업종코드 앞자리: 5521 음식점, 5523 커피·분식 등. 주점(5522)은 제외한다.
     *
     * @var list<string>
     */
    public array $restaurantCodePrefixes = ['5521', '5523'];

    /**
     * 앞자리는 맞지만 음식점 공제율 대상이 아닌 코드: 552301 제과점업.
     *
     * @var list<string>
     */
    public array $nonRestaurantCodes = ['552301'];
}
