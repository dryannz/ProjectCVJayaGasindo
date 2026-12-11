<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Berganti akun di test dianggap memakai sesi baru. Tanpa ini, hash password akun
     * sebelumnya terbawa dan middleware AuthenticateSession mengeluarkan akun berikutnya.
     *
     * @return $this
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $sebelumnya = $this->app['auth']->guard($guard)->user();

        if ($sebelumnya?->getAuthIdentifier() !== $user->getAuthIdentifier()) {
            $this->app['session']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));
        }

        return parent::actingAs($user, $guard);
    }
}
