<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected string $uploadDisk;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->uploadDisk = (string) config('filesystems.uploads', 'public');

        Storage::fake($this->uploadDisk);
    }
}
