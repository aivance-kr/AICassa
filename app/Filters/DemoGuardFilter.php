<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Demo;

/**
 * 데모 모드에서 운영자 화면·회원가입·메일 로그인을 막는다. 대상 경로는 Config\Filters 에 둔다.
 */
class DemoGuardFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! config(Demo::class)->enabled) {
            return null;
        }

        return service('response')->setStatusCode(403)->setBody('데모 사이트에서는 사용할 수 없는 기능입니다.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
