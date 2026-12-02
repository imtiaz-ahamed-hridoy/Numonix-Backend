<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediaUrlTest extends TestCase
{
    public function test_uploads_url_serves_existing_file(): void
    {
        $response = $this->get('/uploads/home-modules/icon_advanced_insights.svg');
        $response->assertStatus(200);
    }

    public function test_storage_uploads_url_serves_existing_file(): void
    {
        $response = $this->get('/storage/uploads/home-modules/icon_advanced_insights.svg');
        $response->assertStatus(200);
    }

    public function test_non_existent_file_returns_404(): void
    {
        $response = $this->get('/storage/uploads/non_existent_image_12345.png');
        $response->assertStatus(404);
    }

    public function test_path_traversal_and_sensitive_files_are_blocked(): void
    {
        $this->get('/storage/../../.env')->assertStatus(404);
        $this->get('/storage/..%2f..%2f.env')->assertStatus(404);
        $this->get('/uploads/../../.env')->assertStatus(404);
        $this->get('/storage/index.php')->assertStatus(404);
        $this->get('/storage/.htaccess')->assertStatus(404);
    }
}
