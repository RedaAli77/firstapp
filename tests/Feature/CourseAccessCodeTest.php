<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseAccessCode;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseAccessCodeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * الطالب يستطيع استخدام كود صالح مرة واحدة.
     */
    public function test_student_can_enroll_using_valid_access_code(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
        ]);

        $accessCode = CourseAccessCode::create([
            'course_id' => $course->id,
            'code' => 'TESTCODE1234',
            'is_used' => false,
        ]);

        $token = $student
            ->createToken('access-code-test')
            ->plainTextToken;

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->postJson('/api/courses/enroll', [
                'code' => 'TESTCODE1234',
            ]);

        $response
            ->assertStatus(201)
            ->assertJson([
                'message' => 'تم الاشتراك في الكورس بنجاح.',
            ]);

        $this->assertDatabaseHas('course_enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'access_code_id' => $accessCode->id,
        ]);

        $this->assertDatabaseHas('course_access_codes', [
            'id' => $accessCode->id,
            'is_used' => true,
            'used_by' => $student->id,
        ]);
    }

    /**
     * كود الدخول المستخدم مسبقًا لا يمكن استخدامه مرة ثانية.
     */
    public function test_used_access_code_cannot_be_used_again(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $firstStudent = User::factory()->create([
            'role' => 'student',
        ]);

        $secondStudent = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'published',
        ]);

        $accessCode = CourseAccessCode::create([
            'course_id' => $course->id,
            'code' => 'ONETIME123456',
            'is_used' => false,
        ]);

        CourseEnrollment::create([
            'student_id' => $firstStudent->id,
            'course_id' => $course->id,
            'access_code_id' => $accessCode->id,
            'enrolled_at' => now(),
        ]);

        $accessCode->update([
            'is_used' => true,
            'used_by' => $firstStudent->id,
            'used_at' => now(),
        ]);

        $token = $secondStudent
            ->createToken('access-code-test')
            ->plainTextToken;

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->postJson('/api/courses/enroll', [
                'code' => 'ONETIME123456',
            ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'message' => 'تم استخدام كود الدخول مسبقًا.',
            ]);

        $this->assertDatabaseMissing('course_enrollments', [
            'student_id' => $secondStudent->id,
            'course_id' => $course->id,
        ]);
    }
}