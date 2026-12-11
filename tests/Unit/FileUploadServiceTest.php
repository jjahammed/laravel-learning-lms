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

    public function test_private_uploads_store_on_local_disk_only(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $service = new FileUploadService();

        $submission = $service->uploadAssignmentSubmissionFile(UploadedFile::fake()->create('work.pdf', 50, 'application/pdf'));
        $receipt = $service->uploadReceipt(UploadedFile::fake()->create('receipt.pdf', 50, 'application/pdf'));
        $assignment = $service->uploadAssignmentFile(UploadedFile::fake()->create('prompt.pdf', 50, 'application/pdf'));
        $resume = $service->uploadResume(UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'));

        Storage::disk('local')->assertExists($submission['file_path']);
        Storage::disk('public')->assertMissing($submission['file_path']);

        Storage::disk('local')->assertExists($receipt);
        Storage::disk('public')->assertMissing($receipt);

        Storage::disk('local')->assertExists($assignment['file_path']);
        Storage::disk('public')->assertMissing($assignment['file_path']);

        Storage::disk('local')->assertExists($resume);
        Storage::disk('public')->assertMissing($resume);
    }

    public function test_upload_rejects_spoofed_extension_with_disallowed_mime(): void
    {
        Storage::fake('local');
        $service = new FileUploadService();

        // Client names it .mp4, but MIME/content is PHP
        $spoofed = UploadedFile::fake()->create('evil.mp4', 10, 'application/x-php');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid video type');

        $service->uploadLessonVideo($spoofed);
    }

    public function test_stored_filename_does_not_use_client_original_name(): void
    {
        Storage::fake('local');
        $service = new FileUploadService();

        $file = UploadedFile::fake()->create('my-secret-client-name.pdf', 10, 'application/pdf');
        $result = $service->uploadAssignmentSubmissionFile($file);

        $this->assertSame('my-secret-client-name.pdf', $result['original_filename']);
        $this->assertStringNotContainsString('my-secret-client-name', $result['file_path']);
        $this->assertStringEndsWith('.pdf', $result['file_path']);
    }
}
