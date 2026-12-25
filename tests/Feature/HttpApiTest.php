<?php

namespace Tests\Feature;

use App\ResellersPanel\ApiException;
use App\ResellersPanel\HttpApi;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpApiTest extends TestCase
{
    private function api(): HttpApi
    {
        return new HttpApi('https://api.duoservers.com', 'mystore', 'secret');
    }

    public function test_it_batches_commands_and_keeps_credentials_out_of_the_url(): void
    {
        Http::fake(['*' => Http::response(serialize([1 => ['error_code' => 0, 'ttl' => 60, 'a' => 1], 2 => ['error_code' => 0, 'ttl' => 0, 'b' => 2]]))]);

        $results = $this->api()->many(['x' => ['countries', 'get'], 'y' => ['products', 'get_plans', ['offered' => 1]]]);

        $this->assertSame(1, $results['x']['a']);
        $this->assertSame(2, $results['y']['b']);
        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r->url() === 'https://api.duoservers.com/'
            && $r['auth_username'] === 'mystore'
            && $r['commands'][2]['command'] === 'get_plans');
    }

    public function test_it_caches_only_results_with_a_ttl(): void
    {
        Http::fake(fn ($r) => Http::response(serialize([1 => ['error_code' => 0, 'ttl' => $r['commands'][1]['section'] === 'countries' ? 3600 : 0]])));

        foreach ([1, 2] as $request) {
            $api = $this->api(); // a new page view
            $api->command('countries', 'get');
            $api->command('products', 'get_plans');
        }

        Http::assertSentCount(3);
    }

    public function test_a_rejected_login_is_reported_for_every_command(): void
    {
        Http::fake(['*' => Http::response(serialize([1 => ['error_code' => 1, 'error_msg' => 'Invalid username and/or password.', 'ttl' => 0]]))]);

        $this->assertSame([1, 1], array_column($this->api()->many([['a', 'b'], ['c', 'd']]), 'error_code'));
        $this->expectExceptionCode(1);
        $this->api()->command('countries', 'get');
    }

    public function test_a_missing_result_is_not_replaced_by_another_commands_result(): void
    {
        Http::fake(['*' => Http::response(serialize([1 => ['error_code' => 0]]))]);
        $this->expectException(ApiException::class);
        $this->api()->many([['a', 'b'], ['c', 'd']]);
    }

    public function test_unreadable_responses_and_objects_are_refused(): void
    {
        Http::fake(['*' => Http::sequence()->push('<html>')->push(serialize(new \ArrayObject))->push('', 500)]);

        foreach (range(1, 3) as $i) {
            try {
                $this->api()->command('validate', 'username_free', ['text' => 'x']);
                $this->fail('Expected an exception');
            } catch (ApiException $e) {
                $this->assertSame(0, $e->getCode());
            }
        }
    }
}
