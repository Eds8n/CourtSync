<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Aucun appel Internet non prévu pendant les tests
        Http::preventStrayRequests();

        // Aucun envoi réel de notification
        Notification::fake();

        // Aucun changement aux vraies images
        Storage::fake('public');
    }
}