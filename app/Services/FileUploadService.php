<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * File Upload Service
 *
 * This service is responsible for uploading files to the storage.
 *
 * @package App\Services
 */
class FileUploadService
{
    /**
     * Upload instructor profile photo
     */
    public function uploadProfilePhoto(UploadedFile $file, string $directory = 'instructors/photos'): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
            ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            5 * 1024 * 1024,
            'Invalid image type. Allowed types: JPEG, PNG, GIF, WEBP',
            'Profile photo size must be less than 5MB'
        );

        return $file->storeAs($directory, $filename, 'public');
    }

    /**
     * Upload instructor resume
     */
    public function uploadResume(UploadedFile $file): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ],
            ['pdf', 'doc', 'docx'],
            10 * 1024 * 1024,
            'Invalid resume type. Allowed types: PDF, DOC, DOCX',
            'Resume size must be less than 10MB'
        );

        return $file->storeAs('instructors/resumes', $filename, 'public');
    }

    /**
     * Upload course featured image
     */
    public function uploadCourseImage(UploadedFile $file): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
            ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            5 * 1024 * 1024,
            'Invalid image type. Allowed types: JPEG, PNG, GIF, WEBP',
            'Image size must be less than 5MB'
        );

        return $file->storeAs('courses/images', $filename, 'public');
    }

    /**
     * Upload course intro video
     */
    public function uploadIntroVideo(UploadedFile $file): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['video/mp4', 'video/avi', 'video/quicktime', 'video/webm', 'video/x-msvideo'],
            ['mp4', 'avi', 'mov', 'webm'],
            500 * 1024 * 1024,
            'Invalid video type. Allowed types: MP4, AVI, MOV, WEBM',
            'Video size must be less than 500MB'
        );

        return $file->storeAs('courses/videos/intro', $filename, 'public');
    }

    /**
     * Upload lesson video
     */
    public function uploadLessonVideo(UploadedFile $file): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['video/mp4', 'video/avi', 'video/quicktime', 'video/webm', 'video/x-msvideo'],
            ['mp4', 'avi', 'mov', 'webm'],
            500 * 1024 * 1024,
            'Invalid video type. Allowed types: MP4, AVI, MOV, WEBM',
            'Video size must be less than 500MB'
        );

        return $file->storeAs('courses/videos/lessons', $filename, 'local');
    }

    /**
     * Upload assignment file
     */
    public function uploadAssignmentFile(UploadedFile $file): array
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'application/zip',
                'application/x-zip-compressed',
                'text/plain',
            ],
            ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt'],
            10 * 1024 * 1024,
            'Invalid file type. Allowed types: PDF, DOC, DOCX, PPT, PPTX, ZIP, TXT',
            'File size must be less than 10MB'
        );

        $path = $file->storeAs('courses/assignments', $filename, 'local');

        return [
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ];
    }

    /**
     * Upload payment receipt
     */
    public function uploadReceipt(UploadedFile $file): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'],
            ['pdf', 'jpg', 'jpeg', 'png'],
            5 * 1024 * 1024,
            'Invalid file type. Allowed types: PDF, JPG, JPEG, PNG',
            'File size must be less than 5MB'
        );

        return $file->storeAs('receipts', $filename, 'local');
    }

    /**
     * Upload branding assets such as logos and favicons.
     */
    public function uploadBrandAsset(UploadedFile $file, string $directory = 'branding'): string
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'],
            ['jpg', 'jpeg', 'png', 'svg', 'webp'],
            3 * 1024 * 1024,
            'Invalid image type. Allowed types: JPG, JPEG, PNG, SVG, WEBP',
            'Image size must be less than 3MB'
        );

        return $file->storeAs("branding/{$directory}", $filename, 'public');
    }

    /**
     * Upload assignment submission file
     */
    public function uploadAssignmentSubmissionFile(UploadedFile $file): array
    {
        $filename = $this->validateAndGenerateFilename(
            $file,
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'application/zip',
                'application/x-zip-compressed',
                'text/plain',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'image/gif',
            ],
            ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'jpg', 'jpeg', 'png', 'gif'],
            10 * 1024 * 1024,
            'Invalid file type. Allowed types: PDF, DOC, DOCX, PPT, PPTX, ZIP, TXT, JPG, JPEG, PNG, GIF',
            'File size must be less than 10MB'
        );

        $path = $file->storeAs('assignment-submissions', $filename, 'local');

        return [
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => (string) $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ];
    }

    /**
     * Validate MIME type, server-detected extension, and file size, then return a safe generated filename.
     */
    protected function validateAndGenerateFilename(
        UploadedFile $file,
        array $allowedTypes,
        array $allowedExtensions,
        int $maxBytes,
        string $typeError,
        string $sizeError
    ): string {
        $mimeType = (string) $file->getMimeType();
        $extension = strtolower((string) ($file->extension() ?? ''));

        if (!in_array($mimeType, $allowedTypes, true) || !in_array($extension, $allowedExtensions, true)) {
            throw new \Exception($typeError);
        }

        if ($file->getSize() > $maxBytes) {
            throw new \Exception($sizeError);
        }

        return time() . '_' . Str::random(10) . '.' . $extension;
    }

    /**
     * Delete old file if exists
     */
    public function deleteFile(?string $filepath, string $disk = 'public'): void
    {
        if ($filepath && Storage::disk($disk)->exists($filepath)) {
            Storage::disk($disk)->delete($filepath);
        }
    }

    /**
     * Delete a lesson video from private storage (and clean up any legacy public copy).
     */
    public function deleteLessonVideo(?string $filepath): void
    {
        if (!$filepath) {
            return;
        }

        $this->deleteFile($filepath, 'local');
        $this->deleteFile($filepath, 'public');
    }

    /**
     * Delete a course intro video from public storage.
     */
    public function deleteIntroVideo(?string $filepath): void
    {
        $this->deleteFile($filepath, 'public');
    }

    /**
     * Delete a private file (assignment, submission, receipt) from local storage (and any legacy public copy).
     */
    public function deletePrivateFile(?string $filepath): void
    {
        if (!$filepath) {
            return;
        }

        $this->deleteFile($filepath, 'local');
        $this->deleteFile($filepath, 'public');
    }
}
