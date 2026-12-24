<?php

use App\Libraries\AnthropicClient;
use App\Libraries\DemoSanitizer;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\RememberModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\StreamFilterTrait;
use Config\Database;
use Config\Demo;
use Config\Services;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * 닫힌 테스트 사이트 데모 모드: 위험 화면 차단, 일회용 계정, DB 정리.
 *
 * @internal
 */
final class DemoModeTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use StreamFilterTrait;

    protected $namespace;

    protected function setUp(): void
    {
        Services::reset();
        parent::setUp();
        config(Demo::class)->enabled = true;
    }

    protected function tearDown(): void
    {
        config(Demo::class)->enabled = false;
        unset($_ENV['ANTHROPIC_API_KEY'], $_SERVER['ANTHROPIC_API_KEY']);
        parent::tearDown();
    }

    #[DataProvider('provideBlocksPathsInDemoMode')]
    public function testBlocksPathsInDemoMode(string $method, string $path): void
    {
        $this->withSession(['operator_authed' => true, 'operator_id' => 'x'])
            ->call($method, $path)->assertStatus(403);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideBlocksPathsInDemoMode(): iterable
    {
        yield '운영자 첫 화면' => ['GET', 'operator'];

        yield '운영자 로그인 화면' => ['GET', 'operator/login'];

        yield '운영자 로그인' => ['POST', 'operator/login'];

        yield '세법 파라미터 수정' => ['POST', 'operator/tax-parameters/2023'];

        yield '회원가입 화면' => ['GET', 'register'];

        yield '회원가입' => ['POST', 'register'];

        yield '메일 로그인 화면' => ['GET', 'login/magic-link'];

        yield '메일 로그인' => ['POST', 'login/magic-link'];

        yield '메일 로그인 확인' => ['GET', 'login/verify-magic-link'];
    }

    public function testPathsStayOpenOutsideDemoMode(): void
    {
        config(Demo::class)->enabled = false;

        $this->get('operator/login')->assertStatus(200);
        $this->get('register')->assertStatus(200);
    }

    /**
     * 로그인 폼은 showTab() 이 열어 준다. 회원가입을 막아도 스크립트는 남아 있어야 한다.
     */
    public function testLandingKeepsLoginTabWhenRegistrationIsOff(): void
    {
        config('Auth')->allowRegistration = false;

        $result = $this->get('/');

        $result->assertStatus(200);
        $result->assertSee('function showTab(name)');
        $result->assertDontSee('id="panel-register"');
        $result->assertDontSee('id="tab-register"');
    }

    public function testLandingShowsRegisterTabWhenRegistrationIsOn(): void
    {
        config('Auth')->allowRegistration = true;

        $result = $this->get('/');

        $result->assertSee('function showTab(name)');
        $result->assertSee('id="panel-register"');
    }

    public function testAiStaysOffEvenWithKey(): void
    {
        $_ENV['ANTHROPIC_API_KEY'] = $_SERVER['ANTHROPIC_API_KEY'] = 'test-key';

        $this->assertNotInstanceOf(AnthropicClient::class, AnthropicClient::fromEnv());

        config(Demo::class)->enabled = false;
        $this->assertInstanceOf(AnthropicClient::class, AnthropicClient::fromEnv());
    }

    public function testIssuedAccountCanLogInAndIsPlainUser(): void
    {
        [$email, $password] = $this->issue();

        $this->assertTrue(auth('session')->check(['email' => $email, 'password' => $password])->isOK());
        $this->assertSame(['user'], $this->user($email)->getGroups());
    }

    public function testIssuingRevokesThePreviousAccount(): void
    {
        [$firstEmail, $firstPassword] = $this->issue();
        $first                        = $this->user($firstEmail);
        $first->generateAccessToken('t');
        model(RememberModel::class)->rememberUser($first, 'sel', 'hash', '2099-01-01 00:00:00');

        [$secondEmail] = $this->issue();

        $this->assertNotSame($firstEmail, $secondEmail);
        $this->assertFalse(auth('session')->check(['email' => $firstEmail, 'password' => $firstPassword])->isOK());
        $this->assertTrue($this->user($firstEmail)->isBanned());
        $this->assertSame([], model(UserIdentityModel::class)->getAllAccessTokens($first));
        $this->dontSeeInDatabase('auth_remember_tokens', ['user_id' => $first->id]);
        $this->assertFalse($this->user($secondEmail)->isBanned());
    }

    public function testRevokeEndsAnOpenSession(): void
    {
        [$email] = $this->issue();
        $user    = $this->user($email);
        $this->actingAs($user)->get('admin/businesses')->assertStatus(200);

        command('demo:account revoke');

        Services::resetSingle('auth');
        $this->withSession(['user' => ['id' => $user->id]])->get('admin/businesses')->assertRedirect();
    }

    public function testRevokeLeavesOtherMembersAlone(): void
    {
        $users = new UserModel();
        $users->save(new User(['email' => 'demo-user@example.com', 'password' => 'secret12345', 'active' => true]));
        $id = $users->getInsertID();

        command('demo:account revoke');

        $this->assertFalse($users->findById($id)->isBanned());
        $this->assertTrue(auth('session')->check(['email' => 'demo-user@example.com', 'password' => 'secret12345'])->isOK());
    }

    public function testCommandsRefuseOutsideDemoMode(): void
    {
        config(Demo::class)->enabled = false;
        $users                       = new UserModel();
        $users->save(new User(['email' => 'keep@example.com', 'password' => 'secret12345', 'active' => true]));

        command('demo:sanitize');
        command('demo:account issue');

        $this->assertSame(1, $users->countAllResults());
    }

    public function testSanitizeKeepsOnlyReferenceData(): void
    {
        $this->seed('App\Database\Seeds\ReferenceDataSeeder');
        $db     = Database::connect();
        $before = $db->table('industry_codes')->countAllResults();
        $users  = new UserModel();
        $users->save(new User(['email' => 'a@example.com', 'password' => 'secret12345', 'active' => true]));
        $db->table('businesses')->insert(['user_id' => $users->getInsertID(), 'name' => '상회']);

        $sanitizer = new DemoSanitizer($db);
        $sanitizer->run();

        foreach (['users', 'auth_identities', 'businesses', 'partners', 'ledger_entries', 'settings'] as $table) {
            $this->assertSame(0, $db->table($table)->countAllResults(), $table);
        }
        $this->assertGreaterThan(0, $before);
        $this->assertSame($before, $db->table('industry_codes')->countAllResults());
        $this->assertGreaterThan(0, $db->table('tax_parameters')->countAllResults());
        $this->assertGreaterThan(0, $db->table('migrations')->countAllResults());
        $this->assertSame([], $sanitizer->missingReferenceData());

        $db->table('tax_parameters')->truncate();
        $this->assertSame(['tax_parameters'], $sanitizer->missingReferenceData());
    }

    /**
     * @return array{string, string}
     */
    private function issue(): array
    {
        $this->resetStreamFilterBuffer();
        command('demo:account issue');
        preg_match('/(demo-[0-9a-f]{10}@demo\.invalid)/', $this->getStreamFilterBuffer(), $email);
        preg_match('/: ([A-Za-z0-9_-]{32})\s*$/', $this->getStreamFilterBuffer(), $password);

        return [$email[1] ?? '', $password[1] ?? ''];
    }

    private function user(string $email): User
    {
        return (new UserModel())->findByCredentials(['email' => $email]);
    }
}
