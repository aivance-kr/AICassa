<?php

namespace App\Controllers\Admin;

use App\Enums\WithholdingIncomeType;
use App\Exceptions\DomainException;
use App\Exceptions\ValidationException;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * 원천징수 계산 도우미(Admin). 장부 입력 폼에 계산 결과만 돌려주고 저장하지 않는다.
 */
class WithholdingController extends BaseAdminController
{
    /**
     * GET /admin/businesses/{businessId}/ledger/withholding?amount=&payment_date=&income_type=
     */
    public function calculate(int $businessId): ResponseInterface
    {
        try {
            service('businessService')->get($this->authUserId(), $businessId);

            $input = [
                'amount'       => $this->request->getGet('amount'),
                'payment_date' => $this->request->getGet('payment_date'),
                'income_type'  => $this->request->getGet('income_type'),
            ];
            $valid = $this->validateData($input, [
                // 13자리(10조 미만)로 제한해 세율 곱셈의 정수 범위를 보장한다.
                'amount'       => 'required|is_natural_no_zero|max_length[13]',
                'payment_date' => 'required|valid_date[Y-m-d]',
                'income_type'  => 'required|in_list[' . implode(',', array_column(WithholdingIncomeType::cases(), 'value')) . ']',
            ]);
            if (! $valid) {
                throw new ValidationException($this->validator->getErrors(), '총지급액·지급일·소득 구분을 확인하세요.');
            }

            $result = service('withholdingCalculator')->calculate(
                (int) $input['amount'],
                new DateTimeImmutable((string) $input['payment_date']),
                WithholdingIncomeType::from((string) $input['income_type']),
            );
        } catch (DomainException $e) {
            return $this->response->setStatusCode($e->httpStatusCode())->setJSON([
                'error' => ['code' => $e->errorCode(), 'message' => $e->getMessage()],
            ]);
        }

        return $this->response->setJSON($result->toArray());
    }
}
