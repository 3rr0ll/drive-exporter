<?php

namespace Tests\Feature;

use App\Services\GoogleDrive\Client\GoogleDriveClient;
use App\Services\GoogleDrive\GoogleDriveService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class DriveSearchTest extends TestCase
{
    use LazilyRefreshDatabase;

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
            ->with(['example.com'], 'backlinks', 'found', 'Marketplace', null, null)
            ->andReturn($result);

        $this->app->instance(GoogleDriveService::class, $mock);

        $this->withSession(['authenticated' => true])
            ->postJson(route('api.drive.search'), [
                'domains' => 'example.com',
                'type' => 'backlinks',
                'status' => 'found',
                'category' => 'Marketplace',
            ])->assertOk()->assertExactJson([
                ...$result,
                'pagination' => ['current_page' => 1, 'per_page' => 25, 'last_page' => 1, 'has_more_pages' => false],
            ]);
    }

    public function test_drive_search_paginates_domains_after_applying_report_filters(): void
    {
        config(['services.google_drive.root_folder_id' => 'test-root']);
        DB::table('drive_sync_states')->insert(['root_folder_id' => 'test-root', 'page_token' => 'test-token']);

        foreach ([
            ['outside-old', 'outside.test', 'Marketplace', '2026-01-31'],
            ['outside-other-category', 'outside.test', 'Archive', '2026-02-10'],
            ['beta-start', 'beta.test', 'Marketplace', '2026-02-01'],
            ['beta-newer', 'beta.test', 'Marketplace', '2026-03-01'],
            ['alpha-end', 'alpha.test', 'Marketplace', '2026-02-28'],
        ] as [$fileId, $domain, $category, $date]) {
            DB::table('drive_files')->insert([
                'file_id' => $fileId,
                'domain' => $domain,
                'type' => 'backlinks',
                'category' => $category,
                'file_name' => $fileId.'.csv',
                'file_date' => $date,
                'file_datetime' => $date.' 08:00:00',
            ]);
        }

        $this->mock(GoogleDriveClient::class)->shouldReceive('listChanges')
            ->with('test-token')->times(3)
            ->andReturn(['changes' => [], 'newStartPageToken' => 'test-token']);

        $filters = [
            'domains' => 'outside.test,beta.test,alpha.test',
            'type' => 'backlinks',
            'status' => 'found',
            'category' => 'marketplace',
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
            'per_page' => 1,
        ];

        $this->withSession(['authenticated' => true])
            ->getJson(route('api.drive.search', $filters))
            ->assertOk()
            ->assertJsonPaths([
                'total' => 2,
                'pagination.last_page' => 2,
                'pagination.has_more_pages' => true,
                'results.0.domain' => 'beta.test',
                'results.0.backlinks.file_id' => 'beta-start',
            ])
            ->assertJsonCount(1, 'results');

        $this->postJson(route('api.drive.search'), [...$filters, 'page' => 2])
            ->assertOk()
            ->assertJsonPaths([
                'total' => 2,
                'pagination.current_page' => 2,
                'pagination.has_more_pages' => false,
                'results.0.domain' => 'alpha.test',
                'results.0.backlinks.file_id' => 'alpha-end',
            ])
            ->assertJsonCount(1, 'results');

        $this->getJson(route('api.drive.search', [...$filters, 'page' => 3]))
            ->assertOk()
            ->assertJsonPaths(['total' => 2, 'pagination.current_page' => 3, 'results' => []]);
    }

    public function test_drive_search_rejects_an_inverted_date_range_and_invalid_pagination(): void
    {
        $this->withSession(['authenticated' => true])
            ->postJson(route('api.drive.search'), [
                'domains' => ['example.com'],
                'date_from' => '2026-03-01',
                'date_to' => '2026-02-01',
                'page' => 0,
                'per_page' => 101,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to', 'page', 'per_page']);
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
