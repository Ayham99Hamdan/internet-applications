<?php

namespace Tests\Unit;

use App\Http\Middleware\ETag;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class ETagMiddlewareTest extends TestCase
{
    private function run(Request $request, ?Response $response = null)
    {
        $response ??= new Response('{"a":1}', 200, ['Content-Type' => 'application/json']);

        return (new ETag())->handle($request, fn () => $response);
    }

    public function test_adds_etag_and_private_cache_control(): void
    {
        config(['perf.etag_enabled' => true]);
        $res = $this->run(Request::create('/x', 'GET'));

        $this->assertSame('"'.md5('{"a":1}').'"', $res->headers->get('ETag'));
        $this->assertStringContainsString('private', $res->headers->get('Cache-Control'));
        $this->assertStringContainsString('Authorization', $res->headers->get('Vary'));
    }

    public function test_returns_304_with_empty_body_when_etag_matches(): void
    {
        config(['perf.etag_enabled' => true]);
        $req = Request::create('/x', 'GET', server: ['HTTP_IF_NONE_MATCH' => '"'.md5('{"a":1}').'"']);
        $res = $this->run($req);

        $this->assertSame(304, $res->getStatusCode());
        $this->assertSame('', $res->getContent());
    }

    public function test_changed_body_gives_200(): void
    {
        config(['perf.etag_enabled' => true]);
        $req = Request::create('/x', 'GET', server: ['HTTP_IF_NONE_MATCH' => '"'.md5('old body').'"']);

        $this->assertSame(200, $this->run($req)->getStatusCode());
    }

    public function test_post_and_errors_are_left_alone(): void
    {
        config(['perf.etag_enabled' => true]);

        $this->assertNull($this->run(Request::create('/x', 'POST'))->headers->get('ETag'));
        $this->assertNull($this->run(Request::create('/x', 'GET'), new Response('no', 404))->headers->get('ETag'));
    }

    public function test_switch_off_does_nothing(): void
    {
        config(['perf.etag_enabled' => false]);

        $this->assertNull($this->run(Request::create('/x', 'GET'))->headers->get('ETag'));
    }
}
