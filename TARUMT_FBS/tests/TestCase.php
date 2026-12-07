<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function be(Authenticatable $user, $guard = null)
    {
        $this->startSession();
        $this->app['session']->forget('password_hash_web');

        return parent::be($user, $guard);
    }

    protected function demoMember(): Member
    {
        return User::where('email', 'demo@student.tarc.edu.my')->firstOrFail()->member;
    }

    protected function demoAdmin(): Admin
    {
        return User::where('email', 'admin@tarc.edu.my')->firstOrFail()->admin;
    }
}
