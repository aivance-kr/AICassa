<?php

namespace App\Enums;

/**
 * 원천징수 대상 사업소득의 구분.
 *
 * 2027-01-01 지급분부터 인적용역 세율이 3% → 2%로 내려가지만, 의료보건용역·보험모집수당·
 * 방문판매 등 판매수당은 3%를 유지한다(소득세법 제129조).
 */
enum WithholdingIncomeType: string
{
    case PersonalService = 'personal_service';   // 일반 인적용역
    case MedicalService  = 'medical_service';    // 의료보건용역(대통령령)
    case InsuranceSales  = 'insurance_sales';    // 보험모집수당
    case DoorToDoorSales = 'door_to_door_sales'; // 방문판매·음료품 계약배달 판매수당

    /**
     * 인하 세율에서 제외되어 종전 세율을 유지하는 구분 여부.
     */
    public function keepsStandardRate(): bool
    {
        return $this !== self::PersonalService;
    }

    /**
     * 소액부징수(소득세법 제86조 제1호) 적용 구분 여부.
     *
     * 시행령 제149조의3은 부가가치세법 제26조 제1항 제15호 인적용역만 예외로 두어 적은 금액도 걷게 한다.
     * 의료보건용역은 같은 항 제5호라 예외가 아니다.
     */
    public function appliesSmallAmountExemption(): bool
    {
        return $this === self::MedicalService;
    }

    /**
     * 한글 표시명.
     */
    public function label(): string
    {
        return match ($this) {
            self::PersonalService => '일반 인적용역(프리랜서)',
            self::MedicalService  => '의료보건용역',
            self::InsuranceSales  => '보험모집수당',
            self::DoorToDoorSales => '방문판매·음료품 계약배달 판매수당',
        };
    }
}
