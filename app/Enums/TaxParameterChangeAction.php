<?php

namespace App\Enums;

/**
 * 세법 파라미터 변경 이력의 종류.
 */
enum TaxParameterChangeAction: string
{
    case Update     = 'update';
    case CreateYear = 'create_year';
}
