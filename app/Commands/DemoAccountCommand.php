<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\RememberModel;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;
use Config\Demo;

/**
 * 개방할 때마다 새 데모 계정을 발급하고, 닫을 때 모두 무효로 만든다.
 * 비밀번호는 한 번만 출력하고 어디에도 저장하지 않는다.
 */
class DemoAccountCommand extends BaseCommand
{
    private const DOMAIN = '@demo.invalid';

    protected $group       = 'Demo';
    protected $name        = 'demo:account';
    protected $description = '데모 계정을 발급하거나 모두 차단합니다.';
    protected $usage       = 'demo:account <issue|revoke>';
    protected $arguments   = ['action' => 'issue: 이전 계정을 끊고 새로 발급, revoke: 모두 차단'];

    public function run(array $params)
    {
        if (! config(Demo::class)->enabled) {
            return $this->fail('데모 모드(demo.enabled)에서만 실행할 수 있습니다.', EXIT_CONFIG);
        }

        return match ($params[0] ?? '') {
            'issue'  => $this->issue(),
            'revoke' => $this->revoke(),
            default  => $this->fail('issue 또는 revoke 를 지정하세요.', EXIT_USER_INPUT),
        };
    }

    private function issue(): int
    {
        $this->revoke();

        $email    = 'demo-' . bin2hex(random_bytes(5)) . self::DOMAIN;
        $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
        $users    = model(UserModel::class);
        $users->save(new User(['email' => $email, 'password' => $password, 'active' => true]));
        $user = $users->findById($users->getInsertID());
        if (! $user instanceof User) {
            return $this->fail('데모 계정을 저장하지 못했습니다.', EXIT_DATABASE);
        }
        $users->addToDefaultGroup($user);

        CLI::write('데모 계정(지금만 표시)', 'green');
        CLI::write('아이디: ' . $email);
        CLI::write("비밀번호: {$password}");

        return EXIT_SUCCESS;
    }

    /**
     * 차단(ban)하면 열려 있던 세션도 다음 요청에서 끊긴다. 로그인 유지 쿠키와 API 토큰은 따로 지운다.
     */
    private function revoke(): int
    {
        $users      = model(UserModel::class);
        $identities = model(UserIdentityModel::class);
        $rows       = $identities->where('type', Session::ID_TYPE_EMAIL_PASSWORD)
            ->like('secret', 'demo-', 'after')->like('secret', self::DOMAIN, 'before')->findAll();

        foreach ($rows as $row) {
            $user = $users->findById($row->user_id);
            if (! $user instanceof User) {
                continue;
            }
            $user->fill(['password' => bin2hex(random_bytes(24))]);
            $users->save($user);
            $user->ban('종료된 데모 계정입니다.');
            $identities->revokeAllAccessTokens($user);
            $identities->revokeAllHmacTokens($user);
            model(RememberModel::class)->purgeRememberTokens($user);
        }
        CLI::write('차단한 데모 계정: ' . count($rows) . '개');

        return EXIT_SUCCESS;
    }

    private function fail(string $message, int $code): int
    {
        CLI::error($message);

        return $code;
    }
}
