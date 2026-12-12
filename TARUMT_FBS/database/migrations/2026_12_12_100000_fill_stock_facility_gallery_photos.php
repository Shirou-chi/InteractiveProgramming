<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STOCK_GALLERY = [
        'badminton1.jpg' => ['badminton2.jpg', 'badminton3.jpg'],
        'basketball3x31.jpg' => ['basketball3x32.jpg', 'basketball3x33.jpg'],
        'basketballfull1.jpg' => ['basketballfull2.jpg', 'basketballfull3.jpg'],
        'football1.jpg' => ['football2.jpg', 'football3.jpg', 'football4.jpg'],
        'futsal1.jpg' => ['futsal2.jpg', 'fuitsal3.jpg'],
        'gym-arenaskyfield1.jpg' => ['gym-arenaskyfield2.jpg', 'gym-arenaskyfield3.jpg', 'gym-arenaskyfield4.jpg'],
        'gym1.jpg' => ['gym3.jpg'],
        'martialartfoyer1.jpg' => ['martialartfoyer2.jpg', 'martialartfoyer3.jpg'],
        'pickleball-sportcomplex1.jpg' => ['pickleball-sportcomplex.jpg', 'pickleball-sportcomplex2.jpg'],
        'pickleball1.jpg' => ['pickleball2.jpg'],
        'snooker1.jpg' => ['snooker2.jpg', 'snooker3.jpg'],
        'squash1.jpg' => ['squash2.jpg', 'sqaush3.jpg'],
        'swimming2.jpg' => ['swimming.jpg', 'swimming3.jpg', 'swimming4.jpg', 'swimming5.jpg'],
        'tennis1.jpg' => ['tennis2.jpg'],
        'track1.jpg' => ['track2.jpg', 'track3.jpg'],
    ];

    public function up(): void
    {
        DB::table('facilities')->where('name', 'Karaoke Room')->whereNull('photo')->update(['photo' => 'karaoke.jpeg']);

        foreach (self::STOCK_GALLERY as $cover => $list) {
            DB::table('facilities')
                ->where('photo', $cover)
                ->where(fn ($query) => $query->whereNull('gallery_photos')->orWhereJsonLength('gallery_photos', 0))
                ->update(['gallery_photos' => json_encode($list)]);
        }
    }

    public function down(): void
    {
        DB::table('facilities')->where('name', 'Karaoke Room')->where('photo', 'karaoke.jpeg')->update(['photo' => null]);

        foreach (self::STOCK_GALLERY as $cover => $list) {
            $facilities = DB::table('facilities')->where('photo', $cover)->get(['id', 'gallery_photos']);

            foreach ($facilities as $facility) {
                if (json_decode($facility->gallery_photos ?? 'null', true) === $list) {
                    DB::table('facilities')->where('id', $facility->id)->update(['gallery_photos' => null]);
                }
            }
        }
    }
};
