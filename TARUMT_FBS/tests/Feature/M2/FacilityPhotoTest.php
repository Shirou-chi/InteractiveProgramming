<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace Tests\Feature\M2;

use App\Models\Facility;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FacilityPhotoTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private Facility $tennis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->seed(FacilitySeeder::class);
        Storage::fake('local');

        $this->tennis = Facility::where('name', 'Tennis')->firstOrFail();
        $this->tennis->update(['gallery_photos' => null]);
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function facilityWithGallery(?array $gallery): Facility
    {
        return Facility::create([
            'category_id' => $this->tennis->category_id,
            'name' => 'Gallery Test Court',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
            'photo' => 'badminton1.jpg',
            'gallery_photos' => $gallery,
        ]);
    }

    private function upload(UploadedFile $photo)
    {
        return $this->updateFacility(['photo' => $photo]);
    }

    private function updateFacility(array $uploads)
    {
        return $this->put('/admin/facilities/' . $this->tennis->id, [
            'category_id' => $this->tennis->category_id,
            'name' => 'Tennis',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'allow_alumni' => '1',
            'allow_public' => '1',
        ] + $uploads);
    }

    private function addFacility(array $photos)
    {
        return $this->post('/admin/facilities', [
            'category_id' => $this->tennis->category_id,
            'name' => 'Photo Test Court',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'opens_at' => '09:00',
            'closes_at' => '21:00',
            'photos' => $photos,
        ]);
    }

    public function test_new_facility_keeps_the_first_photo_as_cover_and_streams_the_gallery(): void
    {
        $png = base64_decode(self::PNG);
        $this->addFacility([
            UploadedFile::fake()->createWithContent('cover.png', $png),
            UploadedFile::fake()->createWithContent('gallery.png', $png),
        ])->assertSessionHasNoErrors();

        $facility = Facility::where('name', 'Photo Test Court')->sole();
        $this->assertCount(1, $facility->gallery_photos);
        $this->assertNotSame($facility->photo, $facility->gallery_photos[0]);
        $paths = [$facility->photo, ...$facility->gallery_photos];
        Storage::disk('local')->assertExists($paths);

        $this->get($facility->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($facility->galleryPhotoUrls()[0])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('facility.photo', ['facility' => $facility, 'photoIndex' => 1]))->assertNotFound();
        $this->get(route('facility.detail', $facility))->assertOk()->assertSee('Photo gallery')->assertSee('Enlarge Photo Test Court gallery photo 1');

        $this->patch(route('facility.admin.facilities.status', $facility), ['is_active' => '0'])->assertSessionHas('status');
        $this->assertFalse($facility->fresh()->is_active);
        Storage::disk('local')->assertExists($paths);
    }

    public function test_invalid_gallery_file_rejects_the_entire_upload(): void
    {
        $this->addFacility([
            UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG)),
            UploadedFile::fake()->createWithContent('invalid.png', 'Plain text'),
        ])->assertSessionHasErrors('photos.1', null, 'newFacility');

        $this->assertDatabaseMissing('facilities', ['name' => 'Photo Test Court']);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_edit_uploads_append_to_the_gallery_and_keep_the_cover(): void
    {
        $cover = $this->tennis->photo;
        $this->updateFacility([
            'photos' => [UploadedFile::fake()->createWithContent('existing.png', base64_decode(self::PNG))],
        ])->assertSessionHasNoErrors();
        $existing = $this->tennis->fresh()->gallery_photos[0];

        $this->updateFacility([
            'photos' => [
                UploadedFile::fake()->createWithContent('side.png', base64_decode(self::PNG)),
                UploadedFile::fake()->createWithContent('back.png', base64_decode(self::PNG)),
            ],
        ])->assertSessionHasNoErrors();

        $facility = $this->tennis->fresh();
        $this->assertSame($cover, $facility->photo);
        $this->assertSame($existing, $facility->gallery_photos[0]);
        $this->assertCount(3, $facility->gallery_photos);
        Storage::disk('local')->assertExists($facility->gallery_photos);
        $this->get($facility->galleryPhotoUrls()[2])->assertOk();
    }

    public function test_edit_uploads_use_the_first_photo_when_the_facility_has_no_cover(): void
    {
        $this->tennis->update(['photo' => null]);
        $this->updateFacility([
            'photos' => [
                UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG)),
                UploadedFile::fake()->createWithContent('side.png', base64_decode(self::PNG)),
            ],
        ])->assertSessionHasNoErrors();

        $facility = $this->tennis->fresh();
        $this->assertNotNull($facility->photo);
        $this->assertCount(1, $facility->gallery_photos);
        Storage::disk('local')->assertExists([$facility->photo, ...$facility->gallery_photos]);
    }

    public function test_real_png_is_stored_on_the_private_disk_with_a_random_name(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('court.png', base64_decode(self::PNG)))->assertSessionHasNoErrors();

        $path = $this->tennis->fresh()->photo;

        $this->assertStringStartsWith('facility-photos/', $path);
        $this->assertStringNotContainsString('court', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_photo_route_streams_the_uploaded_file(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('court.png', base64_decode(self::PNG)));
        $facility = $this->tennis->fresh();

        $this->assertSame(route('facility.photo', $facility), $facility->photoUrl());

        $response = $this->get('/facility-photos/' . $facility->id);
        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
    }

    public function test_photo_route_returns_404_for_seeded_or_missing_photos(): void
    {
        $squash = Facility::where('name', 'Squash')->first();

        $this->get('/facility-photos/' . $squash->id)->assertNotFound();
        $this->assertStringContainsString('images/facilities/squash.jpg', $squash->photoUrl());
    }

    public function test_replacing_a_photo_deletes_the_old_file(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('one.png', base64_decode(self::PNG)));
        $oldPath = $this->tennis->fresh()->photo;

        $this->upload(UploadedFile::fake()->createWithContent('two.png', base64_decode(self::PNG)));

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($this->tennis->fresh()->photo);
    }

    public function test_php_file_renamed_to_jpg_is_rejected(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>'))->assertSessionHasErrors('photo');

        $this->assertSame('tennis1.jpg', $this->tennis->fresh()->photo);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_text_file_with_an_image_mime_type_is_rejected(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('notes.png', 'just some text')->mimeType('image/png'))->assertSessionHasErrors('photo');

        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_oversized_photo_is_rejected(): void
    {
        $this->upload(UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'))->assertSessionHasErrors('photo');

        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_gallery_urls_skip_the_cover_and_keep_the_saved_indexes(): void
    {
        $facility = $this->facilityWithGallery(['badminton1.jpg', 'badminton2.jpg', 'facility-photos/x.jpg']);

        $this->assertSame([
            1 => asset('images/facilities/badminton2.jpg'),
            2 => route('facility.photo', ['facility' => $facility, 'photoIndex' => 2]),
        ], $facility->galleryPhotoUrls());
    }

    public function test_migration_fills_empty_stock_galleries_only(): void
    {
        $empty = $this->facilityWithGallery(null);
        $emptyList = $this->facilityWithGallery([]);
        $uploaded = $this->facilityWithGallery(['facility-photos/keep.jpg']);
        $migration = require database_path('migrations/2026_12_12_100000_fill_stock_facility_gallery_photos.php');

        $karaoke = Facility::where('name', 'Karaoke Room')->firstOrFail();
        $karaoke->update(['photo' => null]);

        $migration->up();

        $this->assertSame('karaoke.jpeg', $karaoke->fresh()->photo);

        $this->assertSame(['badminton2.jpg', 'badminton3.jpg'], $empty->fresh()->gallery_photos);
        $this->assertSame(['badminton2.jpg', 'badminton3.jpg'], $emptyList->fresh()->gallery_photos);
        $this->assertSame(['facility-photos/keep.jpg'], $uploaded->fresh()->gallery_photos);

        $migration->down();

        $this->assertNull($empty->fresh()->gallery_photos);
        $this->assertSame(['facility-photos/keep.jpg'], $uploaded->fresh()->gallery_photos);
    }
}
