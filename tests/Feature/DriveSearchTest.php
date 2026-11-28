<?php

namespace Tests\Feature;

use App\Services\GoogleDrive\GoogleDriveService;
use Mockery;
use Tests\TestCase;

class DriveSearchTest extends TestCase
{
    public function test_google_routes_require_the_current_access_key_session(): void
    {
        config(['app.access_key' => 'test-access-key']);

        $this->get(route('google.auth'))->assertRedirectToRoute('login');
        $this->get(route('google.callback'))->assertRedirectToRoute('login');
        $this->getJson(route('api.google.status'), ['X-Access-Key' => 'test-access-key'])->assertUnauthorized();
        $this->getJson(route('api.drive.search'))->assertUnauthorized();
    }

    public function test_signed_in_users_can_search_by_domain_and_category(): void
    {
        $result = [
            'total' => 1,
            'filters' => ['type' => 'backlinks', 'status' => 'found', 'category' => 'Marketplace'],
            'results' => [['domain' => 'example.com', 'status' => 'found']],
        ];

        $mock = Mockery::mock(GoogleDriveService::class);
        $mock->shouldReceive('searchDomains')
            ->once()
            ->with(['example.com'], 'backlinks', 'found', 'Marketplace')
            ->andReturn($result);

        $this->app->instance(GoogleDriveService::class, $mock);

        $this->withSession(['authenticated' => true])
            ->postJson(route('api.drive.search'), [
                'domains' => 'example.com',
                'type' => 'backlinks',
                'status' => 'found',
                'category' => 'Marketplace',
            ])->assertOk()->assertExactJson($result);
    }

    public function test_invalid_search_filters_return_validation_errors(): void
    {
        $this->withSession(['authenticated' => true])
            ->getJson(route('api.drive.search', ['type' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['domains', 'type']);
    }

    public function test_google_callback_accepts_only_the_state_from_the_signed_in_session(): void
    {
        $mock = Mockery::mock(GoogleDriveService::class);
        $mock->shouldReceive('getAuthUrl')->once()
            ->andReturnUsing(fn (string $state): string => 'https://accounts.google.com/oauth?state='.$state);
        $mock->shouldReceive('handleCallback')->once()->with('test-code')->andReturn([]);
        $this->app->instance(GoogleDriveService::class, $mock);

        $start = $this->withSession(['authenticated' => true])->get(route('google.auth'))->assertRedirect();
        $query = parse_url($start->headers->get('Location'), PHP_URL_QUERY);
        parse_str($query, $parameters);
        $this->assertNotEmpty($parameters['state']);

        $this->getJson(route('google.callback', ['state' => 'wrong-state', 'code' => 'test-code']))->assertBadRequest();

        $callback = route('google.callback', ['state' => $parameters['state'], 'code' => 'test-code']);
        $this->getJson($callback)->assertOk()->assertJsonPath('connected', true);
        $this->getJson($callback)->assertBadRequest();
    }
}
