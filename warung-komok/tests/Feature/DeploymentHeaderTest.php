<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentHeaderTest extends TestCase
{
    public function test_staging_responses_set_nosniff_header(): void
    {
        $repositoryRoot = getenv('TEST_REPO_ROOT') ?: dirname(base_path());
        $nginxConfigPath = $repositoryRoot.DIRECTORY_SEPARATOR.'docker/staging/nginx.conf.template';
        $nginxConfig = file_get_contents($nginxConfigPath);

        $this->assertNotFalse($nginxConfig, 'Expected staging Nginx config to exist.');
        $this->assertStringContainsString('add_header X-Content-Type-Options nosniff always;', $nginxConfig);
    }
}
