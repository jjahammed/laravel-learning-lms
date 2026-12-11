<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssignmentFile;
use App\Models\AssignmentSubmissionFile;
use App\Models\ChatAttachment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileController extends Controller
{
    /**
     * Stream an authorized video file by lesson_id or course_id with byte-range support.
     */
    public function stream(Request $request)
    {
        if ($request->has('path')) {
            return response()->json(['error' => 'Direct file paths are not allowed.'], 400);
        }

        $validated = $request->validate([
            'lesson_id' => ['required_without:course_id', 'integer', 'min:1'],
            'course_id' => ['required_without:lesson_id', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        if (isset($validated['lesson_id'])) {
            $lesson = Lesson::with('topic.course')->find($validated['lesson_id']);
            $course = $lesson?->topic?->course;

            if (!$lesson || !$course || empty($lesson->video_path)) {
                return response()->json(['error' => 'Video not found.'], 404);
            }

            if (!$this->canAccessLesson($user, $lesson, $course)) {
                return response()->json(['error' => 'You are not authorized to access this video.'], 403);
            }

            $relativePath = $lesson->video_path;
            $disks = ['local'];
        } else {
            $course = Course::find($validated['course_id']);

            if (!$course || empty($course->intro_video)) {
                return response()->json(['error' => 'Video not found.'], 404);
            }

            if (!$this->canAccessCourseIntro($user, $course)) {
                return response()->json(['error' => 'You are not authorized to access this video.'], 403);
            }

            $relativePath = $course->intro_video;
            $disks = ['public', 'local'];
        }

        $resolvedFile = $this->resolveSafeStoragePath($relativePath, $disks);

        if (!$resolvedFile) {
            return response()->json(['error' => 'Video file not found.'], 404);
        }

        return new BinaryFileResponse($resolvedFile);
    }

    /**
     * Download an assignment submission file (student owner, approved course instructor, or admin only).
     */
    public function downloadAssignmentSubmission(Request $request, int $id)
    {
        $file = AssignmentSubmissionFile::with('assignmentSubmission.assignment.topic.course')->find($id);
        $submission = $file?->assignmentSubmission;
        $course = $submission?->assignment?->topic?->course;

        if (!$file || !$submission || !$course || empty($file->file_path)) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        $user = $request->user();
        $isAdmin = $this->isAdmin($user);
        $isOwner = $user && (int) $submission->user_id === (int) $user->id;
        $isApprovedInstructor = $user
            && (int) $course->instructor_id === (int) $user->id
            && (bool) ($user->is_approved ?? false);

        if (!$isAdmin && !$isOwner && !$isApprovedInstructor) {
            return response()->json(['error' => 'You are not authorized to access this file.'], 403);
        }

        $resolvedFile = $this->resolveSafeStoragePath($file->file_path, ['local']);
        if (!$resolvedFile) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        return response()->download($resolvedFile, $file->original_filename ?: basename($resolvedFile));
    }

    /**
     * Download a payment receipt (payment owner or admin only).
     */
    public function downloadReceipt(Request $request, int $paymentId)
    {
        $payment = Payment::with('enrollment')->find($paymentId);

        if (!$payment || empty($payment->receipt_file)) {
            return response()->json(['error' => 'Receipt not found.'], 404);
        }

        $user = $request->user();
        $isAdmin = $this->isAdmin($user);
        $isOwner = $user && $payment->enrollment && (int) $payment->enrollment->user_id === (int) $user->id;

        if (!$isAdmin && !$isOwner) {
            return response()->json(['error' => 'You are not authorized to access this receipt.'], 403);
        }

        $resolvedFile = $this->resolveSafeStoragePath($payment->receipt_file, ['local']);
        if (!$resolvedFile) {
            return response()->json(['error' => 'Receipt file not found.'], 404);
        }

        return response()->download($resolvedFile, basename($resolvedFile));
    }

    /**
     * Download a course assignment material file (enrolled student, course instructor, or admin only).
     */
    public function downloadAssignmentFile(Request $request, int $id)
    {
        $file = AssignmentFile::with('assignment.topic.course')->find($id);
        $course = $file?->assignment?->topic?->course;

        if (!$file || !$course || empty($file->file_path)) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        $user = $request->user();
        $isAuthorized = $this->isAdminOrCourseInstructor($user, $course)
            || ($user && Enrollment::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
                ->exists());

        if (!$isAuthorized) {
            return response()->json(['error' => 'You are not authorized to access this file.'], 403);
        }

        $resolvedFile = $this->resolveSafeStoragePath($file->file_path, ['local']);
        if (!$resolvedFile) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        return response()->download($resolvedFile, $file->original_filename ?: basename($resolvedFile));
    }

    /**
     * Download a chat attachment (conversation student or instructor participant only).
     */
    public function downloadChatAttachment(Request $request, int $id)
    {
        $attachment = ChatAttachment::with('message.conversation')->find($id);
        $conversation = $attachment?->message?->conversation;

        if (!$attachment || !$conversation || empty($attachment->file_path)) {
            return response()->json(['error' => 'Attachment not found.'], 404);
        }

        $user = $request->user();
        $isParticipant = $user && (
            (int) $conversation->student_id === (int) $user->id
            || (int) $conversation->instructor_id === (int) $user->id
        );

        if (!$isParticipant) {
            return response()->json(['error' => 'You are not authorized to access this attachment.'], 403);
        }

        $resolvedFile = $this->resolveSafeStoragePath($attachment->file_path, ['local']);
        if (!$resolvedFile) {
            return response()->json(['error' => 'Attachment file not found.'], 404);
        }

        return response()->download($resolvedFile, $attachment->file_name ?: basename($resolvedFile));
    }

    /**
     * Download an instructor resume (instructor owner or admin only).
     */
    public function downloadResume(Request $request, int $userId)
    {
        $instructor = User::find($userId);

        if (!$instructor || empty($instructor->resume)) {
            return response()->json(['error' => 'Resume not found.'], 404);
        }

        $user = $request->user();
        $isOwner = $user && (int) $instructor->id === (int) $user->id;
        $isAdmin = $this->isAdmin($user);

        if (!$isOwner && !$isAdmin) {
            return response()->json(['error' => 'You are not authorized to access this resume.'], 403);
        }

        $resolvedFile = $this->resolveSafeStoragePath($instructor->resume, ['local']);
        if (!$resolvedFile) {
            return response()->json(['error' => 'Resume file not found.'], 404);
        }

        return response()->download($resolvedFile, basename($resolvedFile));
    }

    protected function canAccessLesson($user, Lesson $lesson, Course $course): bool
    {
        if ($this->isAdminOrCourseInstructor($user, $course)) {
            return true;
        }

        if ($lesson->is_preview && $course->status === 'published') {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->exists();
    }

    protected function canAccessCourseIntro($user, Course $course): bool
    {
        if ($course->status === 'published') {
            return true;
        }

        if ($this->isAdminOrCourseInstructor($user, $course)) {
            return true;
        }

        return Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->exists();
    }

    protected function isAdmin($user): bool
    {
        if (!$user) {
            return false;
        }

        return ($user->role === 'admin') || (method_exists($user, 'hasRole') && $user->hasRole('admin'));
    }

    protected function isAdminOrCourseInstructor($user, Course $course): bool
    {
        if (!$user) {
            return false;
        }

        return $this->isAdmin($user) || (int) $course->instructor_id === (int) $user->id;
    }

    /**
     * Resolve a relative storage path within allowed disks without allowing directory traversal.
     *
     * @param  array<int, string>  $disks
     */
    protected function resolveSafeStoragePath(string $storedPath, array $disks = ['local']): ?string
    {
        $normalized = str_replace('\\', '/', trim($storedPath));
        $normalized = ltrim($normalized, '/');

        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }

        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }

        foreach ($disks as $diskName) {
            $disk = Storage::disk($diskName);
            $root = realpath($disk->path(''));

            if ($root === false) {
                continue;
            }

            $candidate = realpath($disk->path($normalized));

            if ($candidate !== false && is_file($candidate) && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) {
                return $candidate;
            }
        }

        return null;
    }
}
