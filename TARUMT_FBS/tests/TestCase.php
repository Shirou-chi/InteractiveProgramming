<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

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

    protected function assertUnitLockedBeforeReads(callable $action)
    {
        $base = DB::transactionLevel();
        $mysql = DB::getDriverName() !== 'sqlite';
        $groups = [];

        Event::listen(TransactionBeginning::class, function () use ($base, &$groups) {
            if (DB::transactionLevel() === $base + 1) {
                $groups[] = [];
            }
        });

        DB::listen(function ($query) use ($base, &$groups) {
            if (DB::transactionLevel() > $base && $groups && str_starts_with(strtolower($query->sql), 'select')) {
                $groups[count($groups) - 1][] = $query->sql;
            }
        });

        $response = $action();
        $checked = 0;

        foreach ($groups as $queries) {
            $isLock = fn ($sql) => $mysql ? str_contains($sql, 'for update') : (bool) preg_match('/^select \* from [`"](bookings|members|units)[`"] where [`"]\1[`"]\.[`"](id|user_id)[`"] = \? (limit 1|or [`"]facility_id[`"] in \(select .*\) order by [`"]id[`"] asc|order by [`"]id[`"] asc)$/', $sql);
            $unitLock = collect($queries)->search(fn ($sql) => $isLock($sql) && preg_match('/^select \* from [`"]units[`"] where [`"]units[`"]\.[`"]id[`"] = \?/', $sql));

            if ($unitLock === false) {
                continue;
            }

            foreach (array_slice($queries, 0, $unitLock) as $sql) {
                $this->assertTrue($isLock($sql), 'Plain read before the unit lock: ' . $sql);
            }

            $checked++;
        }

        $this->assertGreaterThan(0, $checked, 'No transaction locked a unit.');

        return $response;
    }
}
