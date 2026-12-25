<?php

namespace Tests\Unit;

use App\Services\GenieAcsClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GenieAcsClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['genieacs.url' => 'http://127.0.0.1:7557', 'genieacs.recent_minutes' => 15]);
        Http::preventStrayRequests();
    }

    public function test_empty_api_is_connected_not_offline(): void
    {
        Http::fake(['127.0.0.1:7557/devices*' => Http::response([], 200, ['total' => '0'])]);
        $acs = new GenieAcsClient();
        $this->assertSame(['connected'=>true, 'total'=>0, 'recent'=>0, 'other'=>0], $acs->summary());
        $this->assertSame(['connected'=>true, 'items'=>[], 'total'=>0], $acs->page());
    }

    public function test_api_error_does_not_become_zero(): void
    {
        Http::fake(['127.0.0.1:7557/devices*' => Http::response('Unavailable', 503)]);
        $this->assertSame(['connected'=>false, 'total'=>null, 'recent'=>null, 'other'=>null], (new GenieAcsClient())->summary());
    }

    public function test_exact_device_query_does_not_return_credentials(): void
    {
        $id = 'ABC123-ZTE-UNIT%2D01';
        Http::fake(['127.0.0.1:7557/devices*' => Http::response([[
            '_id' => $id,
            '_deviceId' => ['_Manufacturer'=>'ZTE','_ProductClass'=>'F670L','_SerialNumber'=>'UNIT-01'],
            '_lastInform'=>CarbonImmutable::now('UTC')->subMinute()->toIso8601String(),
            'secret'=>'not-for-client',
        ]], 200, ['total'=>'1'])]);
        $result = (new GenieAcsClient())->device($id);
        $this->assertTrue($result['connected']);
        $this->assertSame($id, $result['device']['id']);
        $this->assertSame('recent', $result['device']['state']);
        $this->assertArrayNotHasKey('secret', $result['device']);
        Http::assertSent(function (Request $request) use ($id) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
            return $request->method() === 'GET'
                && json_decode($query['query'], true) === ['_id'=>$id]
                && !str_contains($query['projection'], 'Password');
        });
    }

    public function test_unexpected_device_id_is_rejected(): void
    {
        Http::fake(['127.0.0.1:7557/devices*' => Http::response([['_id'=>'other']], 200, ['total'=>'1'])]);
        $this->assertSame(['connected'=>false, 'device'=>null], (new GenieAcsClient())->device('own'));
    }

    public function test_nonlocal_endpoint_is_not_requested(): void
    {
        config(['genieacs.url'=>'http://192.168.1.1:7557']);
        Http::fake();
        $this->assertFalse((new GenieAcsClient())->page()['connected']);
        Http::assertNothingSent();
    }

    public function test_object_body_is_not_treated_as_empty_array(): void
    {
        Http::fake(['127.0.0.1:7557/devices*' => Http::response('{}', 200)]);
        $this->assertFalse((new GenieAcsClient())->page()['connected']);
    }

    public function test_summary_keeps_total_when_recent_query_fails(): void
    {
        Http::fake(['127.0.0.1:7557/devices*' => Http::sequence()
            ->push([['_id'=>'example']], 200, ['total'=>'10'])
            ->push('unavailable', 503)]);
        $this->assertSame(['connected'=>true, 'total'=>10, 'recent'=>null, 'other'=>null], (new GenieAcsClient())->summary());
    }
}
