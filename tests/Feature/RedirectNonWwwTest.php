<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectNonWww;
use Illuminate\Http\Request;
use Tests\TestCase;

class RedirectNonWwwTest extends TestCase
{
    private function run_middleware(string $method, string $url)
    {
        return (new RedirectNonWww)->handle(Request::create($url, $method), fn () => response('passed', 200));
    }

    public function test_apex_redirects_to_www_keeping_path_and_query(): void
    {
        $res = $this->run_middleware('GET', 'https://pachavellam.com/about?x=1');

        $this->assertSame(301, $res->getStatusCode());
        $this->assertSame('https://www.pachavellam.com/about?x=1', $res->headers->get('Location'));
    }

    public function test_www_is_not_redirected(): void
    {
        $this->assertSame(200, $this->run_middleware('GET', 'https://www.pachavellam.com/about')->getStatusCode());
    }

    public function test_api_health_and_posts_on_apex_are_not_redirected(): void
    {
        $this->assertSame(200, $this->run_middleware('GET', 'https://pachavellam.com/api/home')->getStatusCode());
        $this->assertSame(200, $this->run_middleware('GET', 'https://pachavellam.com/up')->getStatusCode());
        $this->assertSame(200, $this->run_middleware('POST', 'https://pachavellam.com/sign-in')->getStatusCode());
    }
}
