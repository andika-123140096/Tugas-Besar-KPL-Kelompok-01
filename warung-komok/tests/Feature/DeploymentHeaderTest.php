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

    public function test_image_preview_blob_urls_are_allowed_only_for_images(): void
    {
        $repositoryRoot = getenv('TEST_REPO_ROOT') ?: dirname(base_path());
        $configOccurrences = [
            'docker/nginx/default.conf' => 1,
            'docker/staging/nginx.conf.template' => 2,
        ];

        foreach ($configOccurrences as $configPath => $expectedCount) {
            $nginxConfig = file_get_contents($repositoryRoot.DIRECTORY_SEPARATOR.$configPath);

            $this->assertNotFalse($nginxConfig, "Expected {$configPath} to exist.");
            $this->assertSame(
                $expectedCount,
                substr_count($nginxConfig, "img-src 'self' data: blob:;"),
                "Expected all {$configPath} CSP declarations to allow blob URLs for images."
            );
            $this->assertSame(
                $expectedCount,
                substr_count($nginxConfig, 'blob:'),
                "Expected {$configPath} to restrict blob URLs to image sources."
            );
        }
    }
}
