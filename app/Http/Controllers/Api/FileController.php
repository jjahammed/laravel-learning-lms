<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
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

    protected function isAdminOrCourseInstructor($user, Course $course): bool
    {
        if (!$user) {
            return false;
        }

        $isAdmin = ($user->role === 'admin') || (method_exists($user, 'hasRole') && $user->hasRole('admin'));

        return $isAdmin || (int) $course->instructor_id === (int) $user->id;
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
