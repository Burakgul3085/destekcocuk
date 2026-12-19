<?php

namespace Tests;

use App\Models\User;
use App\Support\Texts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Texts::sync();
    }

    protected function asSuper(): User
    {
        $this->actingAs($user = User::factory()->super()->create(['name' => 'Süper Ayşe'])->fresh());

        return $user;
    }

    protected function asAdmin(): User
    {
        $this->actingAs($user = User::factory()->create(['name' => 'Yönetici Ali'])->fresh());

        return $user;
    }
}
