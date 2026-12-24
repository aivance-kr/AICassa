<?php

namespace Config;

use App\Filters\AiBudgetFilter;
use App\Filters\AiRateLimitFilter;
use App\Filters\DemoGuardFilter;
use App\Filters\OperatorAuthFilter;
use App\Filters\OperatorLoginRateLimitFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'                   => CSRF::class,
        'toolbar'                => DebugToolbar::class,
        'honeypot'               => Honeypot::class,
        'invalidchars'           => InvalidChars::class,
        'secureheaders'          => SecureHeaders::class,
        'cors'                   => Cors::class,
        'forcehttps'             => ForceHTTPS::class,
        'pagecache'              => PageCache::class,
        'performance'            => PerformanceMetrics::class,
        'operator'               => OperatorAuthFilter::class,
        'aiRateLimit'            => AiRateLimitFilter::class,
        'aiBudget'               => AiBudgetFilter::class,
        'operatorLoginRateLimit' => OperatorLoginRateLimitFilter::class,
        'demoGuard'              => DemoGuardFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            // CSRF 보호: 세션 기반 웹/Admin 폼에 적용. JWT 무상태 API(api/*)는 제외.
            'csrf' => ['except' => ['api/*']],
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            'secureheaders',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        // 데모 모드에서만 막는다: 세법 값을 바꾸는 운영자 화면, 회원가입, 메일 로그인
        'demoGuard' => ['before' => ['operator', 'operator/*', 'register', 'login/magic-link', 'login/verify-magic-link']],
    ];

    public function __construct()
    {
        parent::__construct();

        // 피처 테스트는 CSRF 토큰 없이 POST 하므로 테스트 환경에서는 CSRF 미적용.
        // (운영/개발 환경에서는 그대로 활성)
        if (ENVIRONMENT === 'testing') {
            unset($this->globals['before']['csrf']);
        }
    }
}
