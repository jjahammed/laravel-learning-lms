<?php

namespace Tests\Unit;

use App\Services\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadServiceTest extends TestCase
{
    public function test_upload_course_image_rejects_oversized_file(): void
    {
        Storage::fake('public');
        $service = new FileUploadService();

        $file = UploadedFile::fake()->image('large.jpg')->size(6000); // > 5MB

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Image size must be less than 5MB');

        $service->uploadCourseImage($file);
    }

    public function test_upload_resume_rejects_disallowed_extension(): void
    {
        Storage::fake('public');
        $service = new FileUploadService();

        $file = UploadedFile::fake()->create('script.php', 10, 'application/x-php');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid resume type');

        $service->uploadResume($file);
    }

    public function test_upload_and_delete_lesson_video_uses_private_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $service = new FileUploadService();

        $file = UploadedFile::fake()->create('lesson.mp4', 100, 'video/mp4');
        $path = $service->uploadLessonVideo($file);

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $service->deleteLessonVideo($path);

        Storage::disk('local')->assertMissing($path);
    }
}
