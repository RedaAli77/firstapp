<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ChatController extends Controller
{
    /**
     * عرض الكورسات التي تحتوي على محادثات.
     */
    public function index(Request $request)
    {
        $page = $request->integer('page', 1);

        $courses = Cache::remember(
            "admin_chats_courses_page_{$page}",
            now()->addMinutes(10),
            function () {
                return Course::query()
                    ->whereHas('messages')
                    ->withCount('messages')
                    ->with([
                        'teacher:id,name,phone',
                    ])
                    ->latest()
                    ->paginate(10);
            }
        );

        return view(
            'admin.chats.index',
            compact('courses')
        );
    }

    /**
     * فتح محادثة كورس محدد.
     */
    public function show(
        Request $request,
        Course $course
    ) {
        $page = $request->integer('page', 1);

        $messages = Cache::remember(
            "admin_chat_course_{$course->id}_page_{$page}",
            now()->addMinutes(10),
            function () use ($course) {

                return CourseMessage::query()
                    ->where(
                        'course_id',
                        $course->id
                    )
                    ->with([
                        'sender:id,name,phone',
                    ])
                    ->orderByDesc('sent_at')
                    ->paginate(30)
                    ->withQueryString();
            }
        );

        return view(
            'admin.chats.show',
            compact(
                'course',
                'messages'
            )
        );
    }
}