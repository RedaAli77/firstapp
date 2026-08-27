<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CourseChatAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        Role::findOrCreate(
            'teacher',
            'web'
        );

        Role::findOrCreate(
            'student',
            'web'
        );
    }

    /**
     * الطالب غير المشترك لا يستطيع دخول شات الكورس.
     */
    public function test_non_enrolled_student_cannot_access_course_chat(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Teacher
        |--------------------------------------------------------------------------
        */

        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $teacher->assignRole(
            'teacher'
        );

        /*
        |--------------------------------------------------------------------------
        | Student
        |--------------------------------------------------------------------------
        */

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $student->assignRole(
            'student'
        );

        /*
        |--------------------------------------------------------------------------
        | Course
        |--------------------------------------------------------------------------
        */

        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Token
        |--------------------------------------------------------------------------
        */

        $token = $student
            ->createToken(
                'test-token'
            )
            ->plainTextToken;

        /*
        |--------------------------------------------------------------------------
        | Request
        |--------------------------------------------------------------------------
        */

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->getJson(
                '/api/courses/' .
                $course->id .
                '/messages'
            );

        /*
        |--------------------------------------------------------------------------
        | Assertions
        |--------------------------------------------------------------------------
        */

        $response
            ->assertStatus(403)
            ->assertJson([
                'message' =>
                    'ليس لديك صلاحية الوصول إلى محادثة هذا الكورس.',
            ]);
    }

    /**
     * الطالب المشترك يستطيع دخول شات الكورس.
     */
    public function test_enrolled_student_can_access_course_chat(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Teacher
        |--------------------------------------------------------------------------
        */

        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $teacher->assignRole(
            'teacher'
        );

        /*
        |--------------------------------------------------------------------------
        | Student
        |--------------------------------------------------------------------------
        */

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $student->assignRole(
            'student'
        );

        /*
        |--------------------------------------------------------------------------
        | Course
        |--------------------------------------------------------------------------
        */

        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Enrollment
        |--------------------------------------------------------------------------
        */

        CourseEnrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'access_code_id' => null,
            'enrolled_at' => now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Token
        |--------------------------------------------------------------------------
        */

        $token = $student
            ->createToken(
                'test-token'
            )
            ->plainTextToken;

        /*
        |--------------------------------------------------------------------------
        | Request
        |--------------------------------------------------------------------------
        */

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->getJson(
                '/api/courses/' .
                $course->id .
                '/messages'
            );

        /*
        |--------------------------------------------------------------------------
        | Assertions
        |--------------------------------------------------------------------------
        */

        $response->assertStatus(200);
    }
}