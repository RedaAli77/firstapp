<?php

namespace App\Events;

use App\Models\CourseMessage;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CourseMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public CourseMessage $message
    ) {
        $this->message->load([
            'sender:id,name,phone',
        ]);
    }

    /**
     * القناة الخاصة بالكورس.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(
                'course.' . $this->message->course_id
            ),
        ];
    }

    /**
     * اسم الحدث الذي يستمع له Flutter.
     */
    public function broadcastAs(): string
    {
        return 'course.message.sent';
    }

    /**
     * البيانات التي يتم إرسالها عبر WebSocket.
     */
    public function broadcastWith(): array
    {
        $sender = $this->message->sender;

        $role = null;

        if ($sender) {
            if ($sender->hasRole('teacher')) {
                $role = 'teacher';
            } elseif ($sender->hasRole('student')) {
                $role = 'student';
            } elseif ($sender->hasRole('admin')) {
                $role = 'admin';
            }
        }

        return [
            'message' => [
                'id' => $this->message->id,

                'course_id' =>
                    $this->message->course_id,

                'sender_id' =>
                    $this->message->sender_id,

                'message' =>
                    $this->message->message,

                'sent_at' =>
                    $this->message
                        ->sent_at
                        ?->toISOString(),

                'sender' => [
                    'id' =>
                        $sender?->id,

                    'name' =>
                        $sender?->name,

                    'phone' =>
                        $sender?->phone,

                    'role' =>
                        $role,
                ],
            ],
        ];
    }
}