<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentContractTest extends TestCase
{
    public function test_staging_configuration_declares_runtime_and_proxy_guardrails(): void
    {
        $dockerfile = $this->repositoryFile('docker/staging/Dockerfile');
        $phpIni = $this->repositoryFile('docker/staging/php.ini');
        $nginx = $this->repositoryFile('docker/staging/nginx.conf.template');
        $supervisor = $this->repositoryFile('docker/staging/supervisord.conf');
        $compose = $this->repositoryFile('docker-compose.staging.yml');

        $this->assertStringContainsString('FROM dependencies AS app', $dockerfile);
        $this->assertStringContainsString('USER www-data', $dockerfile);
        $this->assertStringContainsString('CMD ["/usr/bin/supervisord"', $dockerfile);
        $this->assertStringContainsString('display_errors = Off', $phpIni);
        $this->assertStringContainsString('expose_php = Off', $phpIni);
        $this->assertStringContainsString('client_max_body_size 3m;', $nginx);
        $this->assertStringContainsString('if ($cloudflare_peer = 0)', $nginx);
        $this->assertStringContainsString('if ($origin_verified = 0)', $nginx);
        $this->assertStringContainsString('"1:https" on;', $nginx);
        $this->assertStringContainsString('[program:php-fpm]', $supervisor);
        $this->assertStringContainsString('[program:scheduler]', $supervisor);
        $this->assertSame(2, substr_count($supervisor, 'autorestart=true'));
        $this->assertStringContainsString('APP_DEBUG: "false"', $compose);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE: "true"', $compose);
        $this->assertStringContainsString('CLOUDFLARE_ORIGIN_TOKEN: ${CLOUDFLARE_ORIGIN_TOKEN:?Set a random 64-character hexadecimal origin token}', $compose);
    }

    public function test_ci_configuration_separates_checks_and_gates_deployment(): void
    {
        $workflow = $this->repositoryFile('.github/workflows/staging.yml');
        $npmConfig = $this->repositoryFile('warung-komok/.npmrc');
        $dockerfile = $this->repositoryFile('docker/staging/Dockerfile');

        $this->assertStringContainsString('pull_request:', $workflow);
        $this->assertStringContainsString('branches: [main]', $workflow);
        foreach (['  semgrep:', '  tests:', '  dependency_audit:', '  deploy:'] as $job) {
            $this->assertStringContainsString($job, $workflow);
        }
        $this->assertStringContainsString('needs: [semgrep, tests, dependency_audit]', $workflow);
        $this->assertStringContainsString('audit --locked --format=json', $workflow);
        $this->assertMatchesRegularExpression('/run: semgrep scan --config p\/default .* --error --metrics=off/', $workflow);
        $this->assertStringContainsString('min-release-age=7', $npmConfig);
        $this->assertStringContainsString('npm@11.10.0', $dockerfile);
    }

    private function repositoryFile(string $path): string
    {
        $repositoryRoot = getenv('TEST_REPO_ROOT') ?: dirname(base_path());
        $absolutePath = $repositoryRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $contents = file_get_contents($absolutePath);
        $this->assertNotFalse($contents, 'Expected project file is missing: '.$path);

        return $contents;
    }
}
