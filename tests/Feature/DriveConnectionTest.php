<?php

namespace Tests\Feature;

use App\Models\EnvVariable;
use Google\Client;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\FileList;
use Google\Service\Exception as GoogleException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\MockInterface;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

class DriveConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_drive_settings_require_the_access_key_session(): void
    {
        $this->get(route('settings.drive.index'))->assertRedirectToRoute('login');
        $this->put(route('settings.drive.update'), ['folder_id' => 'drive-folder_123'])->assertRedirectToRoute('login');
        $this->post(route('settings.drive.test'))->assertRedirectToRoute('login');
    }

    public function test_the_root_id_is_saved_to_environment_settings_and_overrides_the_default(): void
    {
        config(['services.google_drive.folder_id' => 'env-folder']);

        $this->withSession(['authenticated' => true])
            ->get(route('settings.drive.index'))
            ->assertOk()
            ->assertSee('env-folder');

        $this->put(route('settings.drive.update'), ['folder_id' => 'drive-folder_123'])
            ->assertRedirectToRoute('settings.drive.index');
        $this->assertDatabaseHas('environment_variables', [
            'key' => 'GOOGLE_DRIVE_FOLDER_ID',
            'value' => 'drive-folder_123',
            'type' => 'google_api',
        ]);

        $this->put(route('settings.drive.update'), ['folder_id' => 'https://drive.google.com/drive/folders/another-id'])
            ->assertSessionHasErrors('folder_id');

        $this->get(route('settings.drive.index'))->assertOk()->assertViewHas('folderId', 'drive-folder_123');
    }

    public function test_the_connection_screen_labels_each_folder_and_keeps_api_errors_private(): void
    {
        $this->configureCredentials();
        config(['services.google_drive.folder_id' => 'env-folder']);
        EnvVariable::create(['key' => 'GOOGLE_DRIVE_FOLDER_ID', 'value' => 'configured-root']);

        $client = $this->mockDriveClient();
        $client->shouldReceive('execute')->times(8)->andReturnUsing(function (RequestInterface $request): DriveFile|FileList {
            $this->assertSame('GET', $request->getMethod());
            parse_str($request->getUri()->getQuery(), $query);
            $this->assertSame('true', $query['supportsAllDrives']);

            if ($request->getUri()->getPath() === '/drive/v3/files/configured-root') {
                return new DriveFile([
                    'id' => 'configured-root',
                    'name' => 'Ahrefs CSV files',
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'driveId' => 'shared-drive',
                ]);
            }

            $this->assertSame('/drive/v3/files', $request->getUri()->getPath());
            $this->assertSame('true', $query['includeItemsFromAllDrives']);
            $this->assertSame('drive', $query['corpora']);
            $this->assertSame('shared-drive', $query['driveId']);
            preg_match("/^'([^']+)' in parents and trashed = false/", $query['q'], $match);

            return match ($match[1]) {
                'configured-root' => new FileList(['files' => [
                    ['id' => 'daily', 'name' => 'Daily Spamcheck'],
                    ['id' => 'market', 'name' => 'Marketplace'],
                    ['id' => 'preparing-one', 'name' => 'Preparing'],
                    ['id' => 'preparing-two', 'name' => 'Preparing'],
                ]]),
                'daily' => new FileList(['files' => [
                    ['id' => 'daily-backlinks', 'name' => 'backlinks'],
                    ['id' => 'daily-overview', 'name' => 'overview'],
                ]]),
                'market' => new FileList(['files' => [['id' => 'market-backlinks', 'name' => 'backlinks']]]),
                'daily-backlinks' => isset($query['pageToken'])
                    ? new FileList(['files' => [['id' => 'csv', 'name' => 'example.csv']]])
                    : new FileList(['files' => [], 'nextPageToken' => 'page-two']),
                'daily-overview' => new FileList(['files' => []]),
                'market-backlinks' => throw new GoogleException('private API detail', 403, null, [['reason' => 'insufficientFilePermissions']]),
            };
        });

        $this->withSession(['authenticated' => true])
            ->post(route('settings.drive.test'))
            ->assertOk()
            ->assertViewHas('checks', function (array $checks): bool {
                $this->assertSame([
                    'Ahrefs CSV files' => 'Accessible',
                    'Ahrefs CSV files / Daily Spamcheck' => 'Accessible',
                    'Ahrefs CSV files / Daily Spamcheck / backlinks' => 'Accessible',
                    'Ahrefs CSV files / Daily Spamcheck / overview' => 'Empty',
                    'Ahrefs CSV files / Marketplace' => 'Accessible',
                    'Ahrefs CSV files / Marketplace / backlinks' => 'Inaccessible',
                    'Ahrefs CSV files / Marketplace / overview' => 'Missing',
                    'Ahrefs CSV files / Preparing' => 'Duplicate folders',
                    'Ahrefs CSV files / Preparing / backlinks' => 'Not checked',
                    'Ahrefs CSV files / Preparing / overview' => 'Not checked',
                ], array_column($checks, 'status', 'path'));

                return true;
            })
            ->assertSee('Test connection')
            ->assertSee('Inaccessible')
            ->assertDontSee('private API detail');
    }

    public function test_a_root_404_does_not_claim_that_subfolders_are_missing(): void
    {
        $this->configureCredentials();
        config(['services.google_drive.folder_id' => 'configured-root']);

        $client = $this->mockDriveClient();
        $client->shouldReceive('execute')->once()->andThrow(new GoogleException('private API detail', 404));

        $this->withSession(['authenticated' => true])
            ->post(route('settings.drive.test'))
            ->assertOk()
            ->assertViewHas('checks', function (array $checks): bool {
                $this->assertSame(['Missing or inaccessible', ...array_fill(0, 9, 'Not checked')], array_column($checks, 'status'));

                return true;
            });
    }

    public function test_a_missing_key_path_is_reported_without_contacting_drive(): void
    {
        config(['services.google_drive.folder_id' => 'configured-root', 'services.google_drive.credentials_path' => '']);
        $this->mockDriveClient()->shouldNotReceive('execute');

        $this->withSession(['authenticated' => true])
            ->post(route('settings.drive.test'))
            ->assertOk()
            ->assertSee('Setup needed')
            ->assertSee('Set the path to a valid Google service account JSON key');
    }

    private function mockDriveClient(): Client&MockInterface
    {
        $client = Mockery::mock(Client::class, [[]])->makePartial();
        $this->instance(Client::class, $client);

        return $client;
    }

    private function configureCredentials(): void
    {
        $disk = Storage::fake('local');
        $disk->put('openssl.cnf', "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $disk->path('openssl.cnf'), 'private_key_bits' => 2048];
        $key = openssl_pkey_new($options);
        $this->assertNotFalse($key);
        $this->assertTrue(openssl_pkey_export($key, $privateKey, null, $options));
        $disk->put('google-credentials.json', json_encode([
            'type' => 'service_account',
            'client_id' => '12345',
            'client_email' => 'drive-check@example.com',
            'private_key' => $privateKey,
        ], JSON_THROW_ON_ERROR));

        config(['services.google_drive.credentials_path' => $disk->path('google-credentials.json')]);
    }
}
