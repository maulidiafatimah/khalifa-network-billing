<?php

namespace Tests\Unit;

use App\Services\GenieAcsClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Request;
use Tests\TestCase;

class GenieAcsRemoteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'genieacs.url' => 'http://10.23.45.67:7557',
            'genieacs.allowed_nbi_url' => 'http://10.23.45.67:7557',
            'genieacs.nbi_auth' => 'none',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            '*' => Http::response([], 200, ['total' => '0']),
        ]);
    }

    public function test_approved_private_nbi(): void
    {
        $result = (new GenieAcsClient())->page();

        $this->assertTrue($result['connected']);

        Http::assertSent(fn(Request $request) =>
            $request->method() === 'GET' &&
            str_starts_with($request->url(), 'http://10.23.45.67:7557/devices?')
        );
    }

    public function test_unapproved_url_is_blocked(): void
    {
        config(['genieacs.allowed_nbi_url' => '']);

        $this->assertFalse((new GenieAcsClient())->page()['connected']);
        Http::assertNothingSent();
    }

    public function test_non_private_http_is_blocked(): void
    {
        config([
            'genieacs.url' => 'http://169.254.169.254:7557',
            'genieacs.allowed_nbi_url' => 'http://169.254.169.254:7557',
        ]);

        $this->assertFalse((new GenieAcsClient())->page()['connected']);
        Http::assertNothingSent();
    }

    public function test_http_credentials_are_blocked(): void
    {
        config([
            'genieacs.nbi_auth' => 'bearer',
            'genieacs.nbi_token' => 'dummy-test-token',
        ]);

        $this->assertFalse((new GenieAcsClient())->page()['connected']);
        Http::assertNothingSent();
    }

    public function test_https_bearer_auth(): void
    {
        config([
            'genieacs.url' => 'https://nbi.example.test',
            'genieacs.allowed_nbi_url' => 'https://nbi.example.test',
            'genieacs.nbi_auth' => 'bearer',
            'genieacs.nbi_token' => 'dummy-test-token',
        ]);

        $this->assertTrue((new GenieAcsClient())->page()['connected']);

        Http::assertSent(fn(Request $request) =>
            $request->hasHeader('Authorization', 'Bearer dummy-test-token')
        );
    }

    public function test_https_basic_auth(): void
    {
        config([
            'genieacs.url' => 'https://nbi.example.test',
            'genieacs.allowed_nbi_url' => 'https://nbi.example.test',
            'genieacs.nbi_auth' => 'basic',
            'genieacs.nbi_username' => 'dummy-user',
            'genieacs.nbi_password' => 'dummy-password',
        ]);

        $this->assertTrue((new GenieAcsClient())->page()['connected']);

        Http::assertSent(fn(Request $request) =>
            $request->hasHeader(
                'Authorization',
                'Basic '.base64_encode('dummy-user:dummy-password')
            )
        );
    }
}
