<?php

use App\Database\Seeds\ReferenceDataSeeder;
use App\DTOs\AssetData;
use App\DTOs\InventoryData;
use App\DTOs\LedgerData;
use App\DTOs\TaxAdjustmentData;
use App\Enums\DepreciationMethod;
use App\Enums\EntryType;
use App\Enums\EvidenceType;
use App\Exceptions\NotFoundException;
use App\Models\AccountModel;
use App\Models\BusinessModel;
use App\Services\AssetService;
use App\Services\LedgerService;
use App\Services\TaxFormService;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * 신고서식 — 소득금액계산서(매출원가·소득금액), 감가상각조정명세서.
 *
 * @internal
 */
final class TaxFormServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $seed = ReferenceDataSeeder::class;
    protected $namespace;
    private TaxFormService $service;
    private LedgerService $ledger;
    private int $userId;
    private int $businessId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TaxFormService();
        $this->ledger  = new LedgerService();

        $users = new UserModel();
        $users->save(new User(['username' => 'owner1', 'email' => 'o@test.com', 'password' => 'secret12345']));
        $this->userId = (int) $users->getInsertID();

        $businesses = model(BusinessModel::class);
        $businesses->insert(['user_id' => $this->userId, 'name' => '내상회']);
        $this->businessId = (int) $businesses->getInsertID();
    }

    private function accountId(string $name): int
    {
        return (int) model(AccountModel::class)->where('name', $name)->first()['id'];
    }

    private function entry(EntryType $type, string $account, int $amount): void
    {
        $this->ledger->create($this->userId, $this->businessId, new LedgerData(
            entryDate: '2024-06-01',
            entryType: $type,
            description: 'x',
            supplyAmount: $amount,
            accountId: $this->accountId($account),
            evidenceType: EvidenceType::TaxInvoice,
        ));
    }

    public function testIncomeStatementWithCostOfGoods(): void
    {
        // 매출 1,000만 / 상품매입 400만 / 임차료 100만
        $this->entry(EntryType::Income, '매출', 10_000_000);
        $this->entry(EntryType::Expense, '상품매입', 4_000_000);
        $this->entry(EntryType::Expense, '임차료', 1_000_000);

        // 재고: 기초상품 50만, 기말상품 150만 → 매출원가 = 50만+400만-150만 = 300만
        $this->service->saveInventory($this->userId, $this->businessId, 2024, new InventoryData(
            goodsBegin: 500_000,
            goodsEnd: 1_500_000,
        ));

        $s = $this->service->incomeStatement($this->userId, $this->businessId, 2024);

        $this->assertSame(10_000_000, $s['total_revenue']);
        $this->assertSame(3_000_000, $s['goods_cogs']);           // 매출원가
        // 필요경비 = 매출원가 300만 + 임차료 100만 = 400만
        $this->assertSame(4_000_000, $s['necessary_expense']);
        // 소득금액 = 1,000만 − 400만 = 600만
        $this->assertSame(6_000_000, $s['income_amount']);
    }

    public function testIncomeStatementWithoutInventory(): void
    {
        // 재고 미입력 시 상품매입이 그대로 필요경비
        $this->entry(EntryType::Income, '매출', 5_000_000);
        $this->entry(EntryType::Expense, '상품매입', 2_000_000);

        $s = $this->service->incomeStatement($this->userId, $this->businessId, 2024);
        // 재고 0이면 매출원가 = 0 + 매입200만 − 0 = 200만 (= 상품매입 그대로)
        $this->assertSame(2_000_000, $s['goods_cogs']);
        $this->assertSame(2_000_000, $s['necessary_expense']);
        $this->assertSame(3_000_000, $s['income_amount']);
    }

    public function testDepreciationAdjustment(): void
    {
        (new AssetService())->create($this->userId, $this->businessId, new AssetData(
            assetType: '비품',
            name: '노트북',
            acquiredAt: '2024-01-01',
            acquisitionCost: 10_000_000,
            depreciationMethod: DepreciationMethod::StraightLine,
            usefulLife: 5,
        ));

        $lines = $this->service->depreciationAdjustment($this->userId, $this->businessId, 2024);
        $this->assertCount(1, $lines);
        $this->assertSame(2_000_000, $lines[0]['depreciation']);
        $this->assertSame('노트북', $lines[0]['name']);
    }

    public function testOtherUserCannotAccess(): void
    {
        $other = new UserModel();
        $other->save(new User(['username' => 'other1', 'email' => 'x@test.com', 'password' => 'secret12345']));

        $this->expectException(NotFoundException::class);
        $this->service->incomeStatement((int) $other->getInsertID(), $this->businessId, 2024);
    }

    public function testAdjustmentsAffectIncomeAmount(): void
    {
        $this->entry(EntryType::Income, '매출', 10_000_000);
        $this->entry(EntryType::Expense, '임차료', 1_000_000);

        $this->service->saveAdjustments($this->userId, $this->businessId, 2024, new TaxAdjustmentData(
            revenueAdd: 500_000,      // ⑬
            expenseExclude: 200_000,  // ⑯
            donationOver: 100_000,    // ⑳
        ));

        $s = $this->service->incomeStatement($this->userId, $this->businessId, 2024);
        $this->assertSame(10_500_000, $s['adjusted_revenue']); // ⑭ = 1000만 +50만
        $this->assertSame(800_000, $s['adjusted_expense']);    // ⑱ = 100만 −20만
        $this->assertSame(9_700_000, $s['pre_income']);        // ⑲ = 1050만 −80만
        $this->assertSame(9_800_000, $s['income_amount']);     // ㉒ = 970만 +10만(기부금한도초과)
    }

    public function testExpenseBreakdownSumsToNecessaryExpense(): void
    {
        $this->entry(EntryType::Income, '매출', 10_000_000);
        $this->entry(EntryType::Expense, '상품매입', 4_000_000);
        $this->entry(EntryType::Expense, '제조노무비', 1_000_000);
        $this->entry(EntryType::Expense, '제조경비', 500_000);
        $this->entry(EntryType::Expense, '급료', 2_000_000);

        $s = $this->service->incomeStatement($this->userId, $this->businessId, 2024);

        // 매출원가 400만 + 제조비용(노무100만+경비50만=150만) + 일반관리비(급료 200만) = 750만
        $this->assertSame(4_000_000, $s['goods_cogs']);
        $this->assertSame(1_500_000, $s['manufacturing']['total']);
        $this->assertSame(2_000_000, $s['general_admin_total']);
        $this->assertSame(
            $s['goods_cogs'] + $s['manufacturing']['total'] + $s['general_admin_total'],
            $s['necessary_expense'],
        );
        $this->assertSame(7_500_000, $s['necessary_expense']);
    }

    public function testFormVersionResolvesByYear(): void
    {
        // 맵에 있는 연도 → 해당 버전
        $v2024 = $this->service->formVersion(2024);
        $this->assertSame('2024-v1', $v2024['version']);
        $this->assertTrue($v2024['supported']);

        // 2025년 이하 귀속의 서식 버전은 새 버전을 추가해도 바뀌지 않는다
        $this->assertSame('2023-v1', $this->service->formVersion(2023)['version']);
        $this->assertSame('2025-v1', $this->service->formVersion(2025)['version']);

        $this->assertSame('2026-v1', $this->service->formVersion(2026)['version']);
        $this->assertSame('2027-v1', $this->service->formVersion(2027)['version']);

        // 맵에 없는 미래 연도 → 최신 버전으로 폴백
        $future = $this->service->formVersion(2999);
        $this->assertSame('2027-v1', $future['version']);

        // 지원 하한 이전 연도 → 미지원 플래그
        $old = $this->service->formVersion(2000);
        $this->assertFalse($old['supported']);

        // 적용 세법 기준연도(as-of) 노출 — 기본 룰셋은 2023 기준선
        $this->assertSame(2023, $v2024['rule_effective_year']);
        $this->assertSame(2023, $future['rule_effective_year']);
    }
}
