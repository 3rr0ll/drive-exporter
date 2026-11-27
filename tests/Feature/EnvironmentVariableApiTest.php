<?php

namespace Tests\Feature;

use App\Models\EnvironmentVariable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class EnvironmentVariableApiTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/environment-variables';

    public function test_api_requires_the_access_key_session_before_looking_up_a_record(): void
    {
        $this->get(self::URL)->assertUnauthorized()->assertJsonPath('message', 'Sign in with your access key.');
        $this->postJson(self::URL.'/999/reveal')->assertUnauthorized();

        $this->withSession(['authenticated' => true])->getJson(self::URL.'/999')->assertNotFound();
    }

    public function test_config_crud_returns_json_and_keeps_literal_values(): void
    {
        $this->withSession(['authenticated' => true]);
        $this->getJson(self::URL)->assertOk()->assertExactJson([]);

        $response = $this->postJson(self::URL, ['key' => 'REPORT_FORMAT', 'type' => 'config', 'value' => '  csv  ', 'note' => 'Export format'])
            ->assertCreated()
            ->assertJsonPath('value', '  csv  ')
            ->assertJsonPath('environments', 'Production');
        $id = $response->json('id');

        $this->postJson(self::URL, ['key' => 'REPORT_FORMAT', 'type' => 'config', 'value' => 'pdf'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('key');

        $this->getJson(self::URL)->assertOk()->assertJsonPath('0.id', $id);
        $this->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('value', '  csv  ');

        $this->putJson(self::URL.'/'.$id, ['key' => 'REPORT_FORMAT', 'type' => 'config', 'value' => 'pdf', 'note' => null])
            ->assertOk()
            ->assertJsonPath('value', 'pdf')
            ->assertJsonPath('note', null);

        $this->deleteJson(self::URL.'/'.$id)->assertOk()->assertExactJson(['success' => true]);
        $this->getJson(self::URL.'/'.$id)->assertNotFound();
    }

    public function test_secrets_are_hidden_and_explicit_reveals_are_audited_without_the_value(): void
    {
        Log::spy();
        $this->withSession(['authenticated' => true]);

        $response = $this->postJson(self::URL, ['key' => 'REPORT_KEY', 'type' => 'secret', 'value' => 'original-test-secret'])
            ->assertCreated()
            ->assertJsonPath('value', null)
            ->assertDontSee('original-test-secret');
        $id = $response->json('id');

        $this->getJson(self::URL)->assertOk()->assertJsonPath('0.value', null)->assertDontSee('original-test-secret');
        $this->getJson(self::URL.'/'.$id)->assertOk()->assertJsonPath('value', null)->assertDontSee('original-test-secret');

        $this->putJson(self::URL.'/'.$id, ['key' => 'REPORT_KEY', 'type' => 'secret', 'value' => ''])
            ->assertOk()
            ->assertJsonPath('value', null);

        $this->putJson(self::URL.'/'.$id, ['key' => 'REPORT_KEY', 'type' => 'config'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $reveal = $this->postJson(self::URL.'/'.$id.'/reveal')->assertOk()->assertExactJson(['value' => 'original-test-secret']);
        $this->assertStringContainsString('no-store', $reveal->headers->get('Cache-Control'));
        Log::shouldHaveReceived('info', ['environment-variable.revealed', [
            'subject_id' => $id,
            'actor_id' => null,
            'key' => 'REPORT_KEY',
        ]])->once();

        $this->putJson(self::URL.'/'.$id, ['key' => 'REPORT_KEY', 'type' => 'config', 'value' => 'new-public-value'])
            ->assertOk()
            ->assertJsonPath('value', 'new-public-value');
    }

    public function test_existing_rows_keep_their_category_and_secret_flag(): void
    {
        $existing = EnvironmentVariable::create(['key' => 'ACCESS_KEY', 'type' => 'auth', 'value' => 'old-private-value', 'is_secret' => true]);

        $this->withSession(['authenticated' => true])
            ->getJson(self::URL.'/'.$existing->id)
            ->assertOk()
            ->assertJsonPath('category', 'auth')
            ->assertJsonPath('type', 'secret')
            ->assertJsonPath('value', null);
    }

    public function test_reveal_requires_csrf_protection(): void
    {
        $this->app->instance('env', 'local');
        $existing = EnvironmentVariable::create(['key' => 'REPORT_KEY', 'value' => 'test-secret', 'is_secret' => true]);

        $this->withSession(['authenticated' => true, '_token' => 'test-csrf-token'])
            ->postJson(self::URL.'/'.$existing->id.'/reveal')
            ->assertStatus(419);

        $this->postJson(self::URL.'/'.$existing->id.'/reveal', [], ['X-CSRF-TOKEN' => 'test-csrf-token'])
            ->assertOk()
            ->assertExactJson(['value' => 'test-secret']);
    }
}
