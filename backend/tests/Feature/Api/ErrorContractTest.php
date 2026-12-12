<?php

namespace Tests\Feature\Api;

use App\Contracts\DeploymentProvider;
use App\Models\Application;
use App\Models\Node;
use App\Models\User;
use App\Providers\FakeDeploymentProvider;
use App\Services\AuthTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_uses_standard_error_contract(): void
    {
        $token = $this->token();
        $this->withToken($token)->getJson('/api/v1/apps/00000000-0000-0000-0000-000000000000')
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND')->assertJsonStructure(['error' => ['code', 'message', 'details'], 'request_id']);
    }

    public function test_provider_failure_is_normalized_and_reservation_is_held_until_cleanup_is_verified(): void
    {
        $token = $this->token();
        config(['services.deployment_provider' => 'dokploy']);
        $node = Node::where('code', 'HOME-01')->firstOrFail();

        $this->withToken($token)->postJson('/api/v1/apps', ['name' => 'Provider Failure', 'repository_url' => 'https://github.com/example/failure'])
            ->assertServiceUnavailable()->assertJsonPath('error.code', 'PROVIDER_UNAVAILABLE')->assertJsonMissing(['exception']);
        $this->assertSame('FAILED', Application::firstOrFail()->status);
        $this->assertSame(0.5, $node->fresh()->cpu_reserved);
        $this->assertSame(512, $node->fresh()->memory_reserved_mb);
        $this->assertSame(2048, $node->fresh()->disk_reserved_mb);
    }

    public function test_failed_environment_setup_holds_reservation_when_provider_cleanup_fails(): void
    {
        $this->app->bind(DeploymentProvider::class, fn (): FakeDeploymentProvider => new class extends FakeDeploymentProvider
        {
            public function setEnvironmentVariables(Application $application, array $variables): void
            {
                throw new \RuntimeException('Environment setup failed.');
            }

            public function delete(Application $application): void
            {
                throw new \RuntimeException('Provider cleanup failed.');
            }
        });
        $node = Node::where('code', 'HOME-01')->firstOrFail();

        $this->withToken($this->token())->postJson('/api/v1/apps', ['name' => 'Cleanup Failure', 'repository_url' => 'https://github.com/example/failure'])
            ->assertServiceUnavailable()->assertJsonPath('error.code', 'PROVIDER_UNAVAILABLE');

        $this->assertSame('FAILED', Application::firstOrFail()->status);
        $this->assertSame(512, $node->fresh()->memory_reserved_mb);
    }

    public function test_failed_environment_setup_releases_reservation_after_provider_cleanup(): void
    {
        $this->app->bind(DeploymentProvider::class, fn (): FakeDeploymentProvider => new class extends FakeDeploymentProvider
        {
            public function setEnvironmentVariables(Application $application, array $variables): void
            {
                throw new \RuntimeException('Environment setup failed.');
            }
        });
        $node = Node::where('code', 'HOME-01')->firstOrFail();

        $this->withToken($this->token())->postJson('/api/v1/apps', ['name' => 'Cleanup Succeeded', 'repository_url' => 'https://github.com/example/failure'])
            ->assertServiceUnavailable()->assertJsonPath('error.code', 'PROVIDER_UNAVAILABLE');

        $this->assertDatabaseCount('applications', 0);
        $this->assertSame(0, $node->fresh()->memory_reserved_mb);
    }

    private function token(): string
    {
        $user = User::factory()->create();

        return app(AuthTokenService::class)->create($user, 'Test')['plain_text_token'];
    }
}
