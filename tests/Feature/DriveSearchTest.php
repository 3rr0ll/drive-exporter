<?php

namespace Tests\Feature;

use App\Services\GoogleDriveService;
use Mockery;
use Tests\TestCase;

class DriveSearchTest extends TestCase
{
    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $response = $this->get('/drive/search');

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_search_files_in_root_folder(): void
    {
        $mock = Mockery::mock(GoogleDriveService::class);
        $mock->shouldReceive('searchFiles')
            ->once()
            ->with('report', null, 25, null)
            ->andReturn([
                'files' => [
                    'Quarterly Report.pdf',
                ],
                'next_page_token' => null,
            ]);

        $this->app->instance(GoogleDriveService::class, $mock);

        $response = $this->withSession(['authenticated' => true])
            ->getJson('/drive/search?q=report&page_size=25');

        $response->assertOk()
            ->assertJson([
                'files' => [
                    'Quarterly Report.pdf',
                ],
                'next_page_token' => null,
            ]);
    }

    public function test_invalid_page_size_returns_validation_error(): void
    {
        $response = $this->withSession(['authenticated' => true])
            ->getJson('/drive/search?page_size=500');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['page_size']);
    }
}
