<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function demoMember(): Member
    {
        return User::where('email', 'demo@student.tarc.edu.my')->firstOrFail()->member;
    }

    protected function demoAdmin(): Admin
    {
        return User::where('email', 'admin@tarc.edu.my')->firstOrFail()->admin;
    }
}
