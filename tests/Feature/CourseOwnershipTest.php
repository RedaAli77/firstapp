<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CourseOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate(
            'teacher',
            'web'
        );
    }

    /**
     * المدرس لا يستطيع تعديل كورس مدرس آخر.
     */
    public function test_teacher_cannot_update_another_teachers_course(): void
    {
        $ownerTeacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $ownerTeacher->assignRole(
            'teacher'
        );

        $otherTeacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $otherTeacher->assignRole(
            'teacher'
        );

        $course = Course::factory()->create([
            'teacher_id' => $ownerTeacher->id,
            'title' => 'Original Course',
            'status' => 'draft',
        ]);

        $token = $otherTeacher
            ->createToken(
                'ownership-test'
            )
            ->plainTextToken;

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->putJson(
                '/api/courses/' . $course->id,
                [
                    'title' =>
                        'Unauthorized Change',
                ]
            );

        $response
            ->assertStatus(403)
            ->assertJson([
                'message' =>
                    'ليس لديك صلاحية تعديل هذه الدورة.',
            ]);

        $this->assertDatabaseHas(
            'courses',
            [
                'id' => $course->id,
                'title' => 'Original Course',
            ]
        );
    }

    /**
     * المدرس صاحب الكورس يستطيع تعديله.
     */
    public function test_course_owner_can_update_own_course(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);

        $teacher->assignRole(
            'teacher'
        );

        $course = Course::factory()->create([
            'teacher_id' => $teacher->id,
            'title' => 'Original Course',
            'status' => 'draft',
        ]);

        $token = $teacher
            ->createToken(
                'ownership-test'
            )
            ->plainTextToken;

        $response = $this
            ->withHeader(
                'Authorization',
                'Bearer ' . $token
            )
            ->putJson(
                '/api/courses/' . $course->id,
                [
                    'title' =>
                        'Updated Course',
                ]
            );

        $response
            ->assertStatus(200)
            ->assertJson([
                'message' =>
                    'تم تعديل الدورة بنجاح.',
            ]);

        $this->assertDatabaseHas(
            'courses',
            [
                'id' => $course->id,
                'title' => 'Updated Course',
            ]
        );
    }
}