<?php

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
        $this->actingAs(User::where('email', 'admin@tarc.edu.my')->firstOrFail());
    }

    private function upload(UploadedFile $photo)
    {
        return $this->put('/admin/facilities/' . $this->tennis->id, [
            'category_id' => $this->tennis->category_id,
            'name' => 'Tennis',
            'building' => 'Sports Complex',
            'booking_mode' => 'unit',
            'allow_alumni' => '1',
            'allow_public' => '1',
            'photo' => $photo,
        ]);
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
}
