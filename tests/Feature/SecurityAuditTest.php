<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentFile;
use App\Models\AssignmentSubmission;
use App\Models\AssignmentSubmissionFile;
use App\Models\ChatAttachment;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();
    }

    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('student');
            $table->string('phone')->nullable();
            $table->decimal('balance', 12, 2)->default(0);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('instructor_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('intro_video')->nullable();
            $table->string('visibility')->default('public');
            $table->string('pricing_model')->default('paid');
            $table->decimal('regular_price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->string('status')->default('published');
            $table->timestamps();
        });

        Schema::create('course_topics', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->string('title');
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_topic_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('video_type')->default('upload');
            $table->string('video_url')->nullable();
            $table->string('video_path')->nullable();
            $table->integer('duration')->default(0);
            $table->boolean('is_preview')->default(false);
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->unsignedBigInteger('bundle_id')->nullable();
            $table->string('payment_method');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('receipt_file')->nullable();
            $table->string('sslcommerz_tran_id')->nullable();
            $table->string('sslcommerz_val_id')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_gateway_settings', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->unique();
            $table->string('name');
            $table->string('type')->default('online');
            $table->json('credentials')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->text('offline_instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('bundle_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bundle_id');
            $table->unsignedBigInteger('course_id');
            $table->timestamps();
        });

        Schema::create('bundle_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('bundle_id');
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true);
            $table->text('bio')->nullable();
            $table->string('resume')->nullable();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_topic_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('assignment_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_id');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('file_size')->nullable();
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->text('submission_text')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status')->default('submitted');
            $table->timestamps();
        });

        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('lesson_id');
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->timestamps();
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_topic_id');
            $table->string('title');
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('quiz_id');
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->string('status')->default('completed');
            $table->timestamps();
        });

        Schema::create('assignment_submission_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_submission_id');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('file_size')->nullable();
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('instructor_id');
            $table->boolean('is_accepted')->default(true);
            $table->boolean('is_closed')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_id');
            $table->text('body')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chat_message_id');
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
    }

    private function createCourseWithLesson(array $lessonOverrides = []): array
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Security Test Course',
            'description' => 'Course description',
            'visibility' => 'public',
            'pricing_model' => 'paid',
            'regular_price' => 100,
            'status' => 'published',
        ]);

        $topic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'order' => 1,
        ]);

        $lesson = Lesson::create(array_merge([
            'course_topic_id' => $topic->id,
            'title' => 'Lesson 1',
            'video_type' => 'upload',
            'video_path' => 'videos/lesson-1.mp4',
            'is_preview' => false,
            'order' => 1,
        ], $lessonOverrides));

        return [$instructor, $course, $lesson];
    }

    public function test_video_stream_requires_authentication(): void
    {
        [, , $lesson] = $this->createCourseWithLesson();

        $response = $this->getJson('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(401);
    }

    public function test_video_stream_rejects_raw_path_and_path_traversal(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        Sanctum::actingAs($student);

        $response = $this->getJson('/api/video/stream?path=../../.env');

        $response->assertStatus(400)
            ->assertJson(['error' => 'Direct file paths are not allowed.']);
    }

    public function test_video_stream_denies_unenrolled_student_for_paid_lesson(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [, , $lesson] = $this->createCourseWithLesson(['is_preview' => false]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(403);
    }

    public function test_video_stream_denies_pending_enrollment(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [, $course, $lesson] = $this->createCourseWithLesson(['is_preview' => false]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_PENDING,
        ]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(403);
    }

    public function test_video_stream_allows_enrolled_student_from_private_storage(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/lesson-1.mp4', 'fake-video-bytes');

        $student = User::factory()->create(['role' => 'student']);
        [, $course, $lesson] = $this->createCourseWithLesson([
            'video_path' => 'videos/lesson-1.mp4',
            'is_preview' => false,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($student);

        $response = $this->get('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(200);
    }

    public function test_video_stream_allows_preview_lesson_for_authenticated_user(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('videos/preview.mp4', 'preview-video-bytes');

        $student = User::factory()->create(['role' => 'student']);
        [, , $lesson] = $this->createCourseWithLesson([
            'video_path' => 'videos/preview.mp4',
            'is_preview' => true,
        ]);

        Sanctum::actingAs($student);

        $response = $this->get('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(200);
    }

    public function test_video_stream_blocks_traversal_in_stored_path_and_hides_filesystem_path(): void
    {
        Storage::fake('local');

        $student = User::factory()->create(['role' => 'student']);
        [, $course, $lesson] = $this->createCourseWithLesson([
            'video_path' => '../../.env',
            'is_preview' => false,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/video/stream?lesson_id=' . $lesson->id);

        $response->assertStatus(404)
            ->assertJson(['error' => 'Video file not found.']);

        $this->assertStringNotContainsString(storage_path(), $response->getContent());
        $this->assertStringNotContainsString(base_path(), $response->getContent());
    }

    public function test_sslcommerz_enroll_initializes_server_to_server_and_never_exposes_store_password(): void
    {
        $student = User::factory()->create(['role' => 'student', 'phone' => '01711111111']);
        [, $course] = $this->createCourseWithLesson();

        PaymentGatewaySetting::create([
            'identifier' => 'sslcommerz',
            'name' => 'SSLCommerz',
            'type' => 'online',
            'is_enabled' => true,
            'credentials' => [
                'store_id' => 'test_store_id',
                'store_password' => 'super_secret_store_password',
                'mode' => 'sandbox',
            ],
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'sessionkey' => 'sslcz_session_123',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/EasyCheckOut/test-session',
            ], 200),
        ]);

        Sanctum::actingAs($student);

        $response = $this->postJson('/api/courses/' . $course->id . '/enroll', [
            'payment_method' => Payment::PAYMENT_METHOD_SSLCOMMERZ,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'gateway_url' => 'https://sandbox.sslcommerz.com/EasyCheckOut/test-session',
                'session_key' => 'sslcz_session_123',
            ])
            ->assertJsonMissingPath('store_password')
            ->assertJsonMissingPath('store_id');

        $this->assertStringNotContainsString('super_secret_store_password', $response->getContent());

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
                && $request['store_id'] === 'test_store_id'
                && $request['store_passwd'] === 'super_secret_store_password';
        });
    }

    public function test_admin_seeder_skips_in_production_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new \Database\Seeders\AdminSeeder())->run();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_seeder_does_not_use_default_password_in_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'testing');

        (new \Database\Seeders\AdminSeeder())->run();

        $admin = User::where('email', 'admin@jjlearning.com')->first();
        $this->assertNotNull($admin);
        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_payment_verification_denies_non_owner(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $attacker = User::factory()->create(['role' => 'student']);
        [, $course] = $this->createCourseWithLesson();

        $enrollment = Enrollment::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'payment_method' => Payment::PAYMENT_METHOD_SSLCOMMERZ,
            'amount' => 100,
            'status' => Payment::STATUS_PENDING,
            'sslcommerz_tran_id' => 'SSLCZ_OWNER_123',
        ]);
        $enrollment->update(['payment_id' => $payment->id]);

        Sanctum::actingAs($attacker);

        $response = $this->postJson('/api/payments/sslcommerz/verify', [
            'tran_id' => 'SSLCZ_OWNER_123',
            'val_id' => 'VAL_123',
            'amount' => 100,
            'enrollment_id' => $enrollment->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_sslcommerz_verify_rejects_amount_mismatch(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [, $course] = $this->createCourseWithLesson();

        PaymentGatewaySetting::create([
            'identifier' => 'sslcommerz',
            'name' => 'SSLCommerz',
            'type' => 'online',
            'is_enabled' => true,
            'credentials' => [
                'store_id' => 'test_store_id',
                'store_password' => 'test_store_password',
                'mode' => 'sandbox',
            ],
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'payment_method' => Payment::PAYMENT_METHOD_SSLCOMMERZ,
            'amount' => 100,
            'status' => Payment::STATUS_PENDING,
            'sslcommerz_tran_id' => 'SSLCZ_TEST_999',
        ]);
        $enrollment->update(['payment_id' => $payment->id]);

        Sanctum::actingAs($student);

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'SSLCZ_TEST_999',
                'amount' => '10.00',
                'currency' => 'BDT',
            ], 200),
        ]);

        $this->postJson('/api/payments/sslcommerz/verify', [
            'tran_id' => 'SSLCZ_TEST_999',
            'val_id' => 'VAL_123',
            'amount' => 100,
            'enrollment_id' => $enrollment->id,
        ])->assertStatus(400)->assertJson(['message' => 'Payment amount mismatch.']);
    }

    public function test_sslcommerz_verify_rejects_currency_mismatch(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        [, $course] = $this->createCourseWithLesson();

        PaymentGatewaySetting::create([
            'identifier' => 'sslcommerz',
            'name' => 'SSLCommerz',
            'type' => 'online',
            'is_enabled' => true,
            'credentials' => [
                'store_id' => 'test_store_id',
                'store_password' => 'test_store_password',
                'mode' => 'sandbox',
            ],
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'payment_method' => Payment::PAYMENT_METHOD_SSLCOMMERZ,
            'amount' => 100,
            'status' => Payment::STATUS_PENDING,
            'sslcommerz_tran_id' => 'SSLCZ_TEST_888',
        ]);
        $enrollment->update(['payment_id' => $payment->id]);

        Sanctum::actingAs($student);

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'SSLCZ_TEST_888',
                'amount' => '100.00',
                'currency' => 'USD',
            ], 200),
        ]);

        $this->postJson('/api/payments/sslcommerz/verify', [
            'tran_id' => 'SSLCZ_TEST_888',
            'val_id' => 'VAL_123',
            'amount' => 100,
            'enrollment_id' => $enrollment->id,
        ])->assertStatus(400)->assertJson(['message' => 'Payment currency mismatch.']);
    }

    public function test_video_stream_does_not_serve_lesson_video_from_public_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('courses/videos/lessons/leaked.mp4', 'public-video-bytes');

        $student = User::factory()->create(['role' => 'student']);
        [, $course, $lesson] = $this->createCourseWithLesson([
            'video_path' => 'courses/videos/lessons/leaked.mp4',
            'is_preview' => false,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/video/stream?lesson_id=' . $lesson->id)
            ->assertStatus(404)
            ->assertJson(['error' => 'Video file not found.']);
    }

    public function test_assignment_submission_download_authorization(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('assignment-submissions/student-work.pdf', 'pdf-bytes');

        [$instructor, $course] = $this->createCourseWithLesson();
        $topic = CourseTopic::where('course_id', $course->id)->first();
        $student = User::factory()->create(['role' => 'student']);
        $otherUser = User::factory()->create(['role' => 'student']);

        $assignment = Assignment::create([
            'course_topic_id' => $topic->id,
            'title' => 'Assignment 1',
            'order' => 1,
        ]);

        $submission = AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
        ]);

        $file = AssignmentSubmissionFile::create([
            'assignment_submission_id' => $submission->id,
            'file_path' => 'assignment-submissions/student-work.pdf',
            'original_filename' => 'student-work.pdf',
        ]);

        $url = '/api/files/assignment-submissions/' . $file->id;

        // Unauthenticated
        $this->getJson($url)->assertStatus(401);

        // Other user denied
        Sanctum::actingAs($otherUser);
        $this->getJson($url)->assertStatus(403);

        // Student owner allowed
        Sanctum::actingAs($student);
        $this->get($url)->assertStatus(200);

        // Unapproved instructor denied
        $unapprovedInstructor = User::factory()->create(['role' => 'instructor', 'is_approved' => false]);
        $course->update(['instructor_id' => $unapprovedInstructor->id]);
        Sanctum::actingAs($unapprovedInstructor);
        $this->getJson($url)->assertStatus(403);

        // Approved course instructor allowed
        $course->update(['instructor_id' => $instructor->id]);
        Sanctum::actingAs($instructor);
        $this->get($url)->assertStatus(200);
    }

    public function test_payment_receipt_download_authorization(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('receipts/my-receipt.pdf', 'receipt-bytes');

        [, $course] = $this->createCourseWithLesson();
        $owner = User::factory()->create(['role' => 'student']);
        $otherUser = User::factory()->create(['role' => 'student']);

        $enrollment = Enrollment::create([
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'payment_method' => Payment::PAYMENT_METHOD_OFFLINE,
            'amount' => 100,
            'status' => Payment::STATUS_PENDING,
            'receipt_file' => 'receipts/my-receipt.pdf',
        ]);

        $url = '/api/files/receipts/' . $payment->id;

        // Unauthenticated
        $this->getJson($url)->assertStatus(401);

        // Other user denied
        Sanctum::actingAs($otherUser);
        $this->getJson($url)->assertStatus(403);

        // Payment owner allowed
        Sanctum::actingAs($owner);
        $this->get($url)->assertStatus(200);
    }

    public function test_assignment_material_download_requires_enrollment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('courses/assignments/guide.pdf', 'guide-bytes');

        [, $course] = $this->createCourseWithLesson();
        $topic = CourseTopic::where('course_id', $course->id)->first();
        $enrolledStudent = User::factory()->create(['role' => 'student']);
        $unenrolledStudent = User::factory()->create(['role' => 'student']);

        Enrollment::create([
            'user_id' => $enrolledStudent->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        $assignment = Assignment::create([
            'course_topic_id' => $topic->id,
            'title' => 'Assignment 1',
            'order' => 1,
        ]);

        $file = AssignmentFile::create([
            'assignment_id' => $assignment->id,
            'file_path' => 'courses/assignments/guide.pdf',
            'original_filename' => 'guide.pdf',
        ]);

        $url = '/api/files/assignments/' . $file->id;

        Sanctum::actingAs($unenrolledStudent);
        $this->getJson($url)->assertStatus(403);

        Sanctum::actingAs($enrolledStudent);
        $this->get($url)->assertStatus(200);
    }

    public function test_assignment_submission_upload_uses_private_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [$instructor, $course] = $this->createCourseWithLesson();
        $topic = CourseTopic::where('course_id', $course->id)->first();
        $student = User::factory()->create(['role' => 'student']);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_APPROVED,
        ]);

        $assignment = Assignment::create([
            'course_topic_id' => $topic->id,
            'title' => 'Upload Assignment',
            'order' => 1,
        ]);

        Sanctum::actingAs($student);

        $file = \Illuminate\Http\UploadedFile::fake()->create('homework.pdf', 100, 'application/pdf');

        $response = $this->post('/api/user/courses/' . $course->id . '/assignments/' . $assignment->id . '/submit', [
            'submission_text' => 'Here is my submission',
            'file' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $submissionFile = AssignmentSubmissionFile::firstOrFail();

        Storage::disk('local')->assertExists($submissionFile->file_path);
        Storage::disk('public')->assertMissing($submissionFile->file_path);

        // Authorized student owner can download via protected endpoint
        $this->get('/api/files/assignment-submissions/' . $submissionFile->id)
            ->assertStatus(200);

        // Approved course instructor can also download
        Sanctum::actingAs($instructor);
        $this->get('/api/files/assignment-submissions/' . $submissionFile->id)
            ->assertStatus(200);
    }

    public function test_chat_attachment_private_storage_and_participant_authorization(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $student = User::factory()->create(['role' => 'student']);
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $outsider = User::factory()->create(['role' => 'student']);

        $conversation = Conversation::create([
            'student_id' => $student->id,
            'instructor_id' => $instructor->id,
            'is_accepted' => true,
            'is_closed' => false,
        ]);

        $uploaded = \Illuminate\Http\UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf');

        $chatService = app(\App\Services\ChatService::class);
        $message = $chatService->sendMessage($conversation->id, $student->id, 'See attached', [$uploaded]);

        $attachment = ChatAttachment::where('chat_message_id', $message->id)->firstOrFail();

        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);

        $this->assertStringContainsString('/api/files/chat-attachments/' . $attachment->id, $attachment->url);
        $this->assertStringNotContainsString('/storage/', $attachment->url);

        $url = '/api/files/chat-attachments/' . $attachment->id;

        // Unauthenticated denied
        $this->getJson($url)->assertStatus(401);

        // Participant outside this conversation denied
        Sanctum::actingAs($outsider);
        $this->getJson($url)->assertStatus(403);

        // Conversation student allowed
        Sanctum::actingAs($student);
        $this->get($url)->assertStatus(200);

        // Conversation instructor allowed
        Sanctum::actingAs($instructor);
        $this->get($url)->assertStatus(200);
    }

    public function test_instructor_resume_private_storage_and_authorization(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true]);
        $otherUser = User::factory()->create(['role' => 'student']);

        $service = new \App\Services\FileUploadService();
        $resumePath = $service->uploadResume(\Illuminate\Http\UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'));
        $instructor->update(['resume' => $resumePath]);

        Storage::disk('local')->assertExists($resumePath);
        Storage::disk('public')->assertMissing($resumePath);

        $url = '/api/files/resumes/' . $instructor->id;

        // Unauthenticated denied
        $this->getJson($url)->assertStatus(401);

        // Other user denied
        Sanctum::actingAs($otherUser);
        $this->getJson($url)->assertStatus(403);

        // Instructor owner allowed
        Sanctum::actingAs($instructor);
        $this->get($url)->assertStatus(200);

        // Admin allowed
        Sanctum::actingAs($admin);
        $this->get($url)->assertStatus(200);
    }
}
