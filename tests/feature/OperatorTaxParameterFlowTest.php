<?php

use App\Database\Seeds\ReferenceDataSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * 운영자 세법 파라미터 화면 — 변경 이력 기록·표시.
 *
 * @internal
 */
final class OperatorTaxParameterFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    private const OPERATOR = ['operator_authed' => true, 'operator_id' => 'op-kim'];

    protected $seed = ReferenceDataSeeder::class;
    protected $namespace;

    protected function setUp(): void
    {
        Services::reset();
        parent::setUp();
    }

    public function testUpdateIsShownInHistoryWithOperator(): void
    {
        $this->withSession(self::OPERATOR)
            ->post('/operator/tax-parameters/2023', ['params' => ['memorandum_value' => '2345']])
            ->assertRedirect();

        // 저장은 UTC, 화면은 한국 시간
        $this->db->table('tax_parameter_changes')->update(['created_at' => '2026-12-31 20:00:00']);

        $res = $this->withSession(self::OPERATOR)->get('/operator/tax-parameters/2023');

        $res->assertOK();
        $res->assertSee('변경 이력');
        $res->assertSee('op-kim');
        $res->assertSee('2345');
        $res->assertSee('2027-01-01 05:00');
    }

    public function testEmptyHistoryIsStated(): void
    {
        $this->withSession(self::OPERATOR)
            ->get('/operator/tax-parameters/2023')
            ->assertSee('기록된 변경이 없습니다');
    }
}
