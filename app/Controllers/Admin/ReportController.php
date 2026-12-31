<?php

namespace App\Controllers\Admin;

use App\DTOs\InventoryData;
use App\DTOs\TaxAdjustmentData;
use App\Exceptions\NotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * 리포트(Admin). 영업현황표 + 종합소득세 신고서식.
 */
class ReportController extends BaseAdminController
{
    /**
     * 영업현황표.
     */
    public function businessStatus(int $businessId): RedirectResponse|string
    {
        $business = $this->business($businessId);
        if ($business === null) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        $years = service('ledgerService')->availableYears($this->authUserId(), $businessId);

        $requested = $this->request->getGet('fiscal_year');
        $year      = $requested !== null && $requested !== ''
            ? (int) $requested
            : ($years[0] ?? (int) date('Y'));

        $statement = service('summaryService')->monthlyStatement($this->authUserId(), $businessId, $year);
        $vatCredit = service('vatCreditService');
        $yearEnd   = sprintf('%04d-12-31', $year);

        return $this->render('admin/reports/business_status', [
            'business'               => $business,
            'statement'              => $statement,
            'years'                  => $years,
            'year'                   => $year,
            'wageNotices'            => service('taxDeadlineService')->wageStatementNotices($year, $statement['wage_months']),
            'cardCredit'             => $statement['card_sales'] > 0 ? $vatCredit->estimateCardSales($yearEnd, $statement['card_sales']) : null,
            'showsDeemedInputNotice' => $vatCredit->showsDeemedInputNotice($business['industry_code'] ?? null, $yearEnd),
        ]);
    }

    /**
     * 종합소득세 신고서식(소득금액계산서·필요경비명세서·감가상각조정명세서) + 재고 입력.
     */
    public function taxForms(int $businessId): RedirectResponse|string
    {
        $business = $this->business($businessId);
        if ($business === null) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        $years     = service('ledgerService')->availableYears($this->authUserId(), $businessId);
        $requested = $this->request->getGet('fiscal_year');
        $year      = $requested !== null && $requested !== ''
            ? (int) $requested
            : ($years[0] ?? (int) date('Y'));

        $tax = service('taxFormService');

        return $this->render('admin/reports/tax_forms', [
            'business'     => $business,
            'years'        => $years,
            'year'         => $year,
            'statement'    => $tax->incomeStatement($this->authUserId(), $businessId, $year),
            'depreciation' => $tax->depreciationAdjustment($this->authUserId(), $businessId, $year),
            'adjustments'  => $tax->adjustments($this->authUserId(), $businessId, $year),
            'formVersion'  => $tax->formVersion($year),
        ]);
    }

    /**
     * 신고 전 AI 이상탐지 리포트(JSON). 결정적 규칙 + 선택적 AI 오분류 점검.
     * POST /admin/businesses/{businessId}/reports/anomalies
     */
    public function anomalies(int $businessId): ResponseInterface
    {
        // CSRF 재생성 대응(다른 AJAX 엔드포인트와 동일).
        $csrf = ['csrf_name' => csrf_token(), 'csrf_hash' => csrf_hash()];

        $year = (int) $this->request->getPost('fiscal_year');
        if ($year <= 0) {
            $year = (int) date('Y');
        }

        try {
            $report = service('anomalyDetectionService')->analyze($this->authUserId(), $businessId, $year);
        } catch (NotFoundException) {
            return $this->response->setStatusCode(404)->setJSON($csrf + [
                'error' => ['code' => 'NOT_FOUND', 'message' => '사업장을 찾을 수 없습니다.'],
            ]);
        }

        return $this->response->setJSON($report->toArray() + $csrf);
    }

    /**
     * 세무조정(⑫⑬⑯⑰⑳㉑) 저장.
     */
    public function saveAdjustments(int $businessId): RedirectResponse
    {
        $year = (int) $this->request->getPost('fiscal_year');

        try {
            service('taxFormService')->saveAdjustments(
                $this->authUserId(),
                $businessId,
                $year,
                TaxAdjustmentData::fromArray($this->request->getPost()),
            );
        } catch (NotFoundException) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        return redirect()->to("/admin/businesses/{$businessId}/reports/tax-forms?fiscal_year={$year}")
            ->with('message', '세무조정이 저장되었습니다.');
    }

    /**
     * 재고(기초·기말 상품/재료) 저장.
     */
    public function saveInventory(int $businessId): RedirectResponse
    {
        $year = (int) $this->request->getPost('fiscal_year');

        try {
            service('taxFormService')->saveInventory(
                $this->authUserId(),
                $businessId,
                $year,
                InventoryData::fromArray($this->request->getPost()),
            );
        } catch (NotFoundException) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        return redirect()->to("/admin/businesses/{$businessId}/reports/tax-forms?fiscal_year={$year}")
            ->with('message', '재고가 저장되었습니다.');
    }

    /**
     * 신고서식 인쇄용 페이지(브라우저 인쇄 → PDF 저장). 관리 UI 없는 독립 문서.
     */
    public function taxFormsPrint(int $businessId): RedirectResponse|string
    {
        $business = $this->business($businessId);
        if ($business === null) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        $year = $this->resolveYear($businessId);
        $tax  = service('taxFormService');

        return view('admin/reports/tax_forms_print', [
            'business'     => $business,
            'year'         => $year,
            'statement'    => $tax->incomeStatement($this->authUserId(), $businessId, $year),
            'depreciation' => $tax->depreciationAdjustment($this->authUserId(), $businessId, $year),
            'formVersion'  => $tax->formVersion($year),
        ]);
    }

    /**
     * 신고서식 3종 엑셀 다운로드.
     */
    public function taxFormsExcel(int $businessId): RedirectResponse|ResponseInterface
    {
        $business = $this->business($businessId);
        if ($business === null) {
            return redirect()->to('/admin/businesses')->with('error', '사업장을 찾을 수 없습니다.');
        }

        $year = $this->resolveYear($businessId);
        $tax  = service('taxFormService');

        $version = $tax->formVersion($year);
        $book    = service('taxFormExporter')->spreadsheet(
            $business,
            $tax->incomeStatement($this->authUserId(), $businessId, $year),
            $tax->depreciationAdjustment($this->authUserId(), $businessId, $year),
            $year,
            $version['version'],
            $version['rule_effective_year'],
        );

        ob_start();
        (new Xlsx($book))->save('php://output');
        $content = (string) ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', "attachment; filename=\"tax-forms-{$year}.xlsx\"")
            ->setBody($content);
    }

    /**
     * 요청 연도 또는 최신 귀속연도(없으면 올해).
     */
    private function resolveYear(int $businessId): int
    {
        $years     = service('ledgerService')->availableYears($this->authUserId(), $businessId);
        $requested = $this->request->getGet('fiscal_year');

        return $requested !== null && $requested !== ''
            ? (int) $requested
            : ($years[0] ?? (int) date('Y'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function business(int $businessId): ?array
    {
        try {
            return service('businessService')->get($this->authUserId(), $businessId);
        } catch (NotFoundException) {
            return null;
        }
    }
}
