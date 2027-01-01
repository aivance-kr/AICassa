<?php

use App\DTOs\BusinessData;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * Admin 사업장 화면 — 인증·라우팅·컨트롤러 동작 통합 검증.
 *
 * 주의: 이 환경의 PHP 출력 핸들러가 응답 본문의 비ASCII를 HTML 엔티티로
 * 변환하므로, 한글 문자열 대신 ASCII 마커/DB 상태로 단언한다.
 *
 * @internal
 */
final class AdminBusinessFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $namespace;

    protected function setUp(): void
    {
        Services::reset(); // Shield 인증/세션 상태 격리(테스트 순서 의존 방지)
        parent::setUp();
    }

    private function makeUser(): User
    {
        $users = new UserModel();
        $users->save(new User(['username' => 'admin1', 'email' => 'admin@test.com', 'password' => 'secret12345']));

        return $users->findById($users->getInsertID());
    }

    public function testUnauthenticatedIsRedirected(): void
    {
        $this->get('/admin/businesses')->assertRedirect();
    }

    public function testAuthenticatedCanViewList(): void
    {
        $result = $this->actingAs($this->makeUser())->get('/admin/businesses');
        $result->assertOK();
        $result->assertSee('/admin/businesses/new'); // 등록 버튼 링크(ASCII)
    }

    public function testCreatePersistsScopedToUser(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post('/admin/businesses', ['name' => '테스트상회', 'is_manufacturing' => '1'])
            ->assertRedirectTo('/admin/businesses');

        // 컨트롤러 경로로 저장된 결과를 서비스로 검증
        $list = service('businessService')->listForUser((int) $user->id);
        $this->assertCount(1, $list);
        $this->assertSame('테스트상회', $list[0]['name']);
        $this->assertSame(1, (int) $list[0]['is_manufacturing']);
    }

    public function testStartupReliefFieldsArePersistedAndCleared(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/admin/businesses', [
            'name'              => '창업상회',
            'opened_on'         => '2025-03-02',
            'is_startup_relief' => '1',
            'is_youth_startup'  => '1',
        ])->assertRedirectTo('/admin/businesses');

        $saved = service('businessService')->listForUser((int) $user->id)[0];
        $this->assertSame('2025-03-02', $saved['opened_on']);
        $this->assertSame(1, (int) $saved['is_startup_relief']);
        $this->assertSame(1, (int) $saved['is_youth_startup']);

        $form = $this->actingAs($user)->get("/admin/businesses/{$saved['id']}/edit");
        $form->assertOK();
        $form->assertSee('value="2025-03-02"');

        // 선택 입력이므로 비우고 체크를 해제하면 초기화된다
        $this->actingAs($user)
            ->post("/admin/businesses/{$saved['id']}", ['name' => '창업상회', 'opened_on' => ''])
            ->assertRedirectTo('/admin/businesses');

        $cleared = service('businessService')->get((int) $user->id, (int) $saved['id']);
        $this->assertNull($cleared['opened_on']);
        $this->assertSame(0, (int) $cleared['is_startup_relief']);
        $this->assertSame(0, (int) $cleared['is_youth_startup']);
    }

    public function testInvalidOpenedOnIsRejected(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post('/admin/businesses', ['name' => '창업상회', 'opened_on' => '2025-02-30'])
            ->assertRedirect();

        $this->assertCount(0, service('businessService')->listForUser((int) $user->id));
    }

    public function testCreateWithEmptyNameRedirectsBack(): void
    {
        $result = $this->actingAs($this->makeUser())->post('/admin/businesses', ['name' => '']);
        $result->assertRedirect();

        $this->assertCount(0, service('businessService')->listForUser((int) auth()->id()));
    }

    public function testCannotEditOtherUsersBusiness(): void
    {
        $owner = $this->makeUser();
        $id    = service('businessService')->create((int) $owner->id, BusinessData::fromArray(['name' => '내상회']));

        $intruder = new UserModel();
        $intruder->save(new User(['username' => 'intruder', 'email' => 'intruder@test.com', 'password' => 'secret12345']));
        $intruderUser = $intruder->findById($intruder->getInsertID());

        // 타 사용자 사업장 수정 폼 접근 → 목록으로 리다이렉트
        $this->actingAs($intruderUser)->get("/admin/businesses/{$id}/edit")->assertRedirect();
    }
}
