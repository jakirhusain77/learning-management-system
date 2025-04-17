<?php

namespace Modules\CourseCompletionMaster\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CourseCompletionEmail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    private array $bodyData;
    private $mailBody;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(array $bodyData, $mailBody)
    {
        $this->bodyData = $bodyData;
        $this->mailBody = $mailBody;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // $body = Str::replace(
        //     '<code>{name}</code>',
        //     $this->bodyData['name'],
        //     $this->mailBody
        // );
        // $body = Str::replace(
        //     '<code>{course_name}</code>',
        //     $this->bodyData['course_name'],
        //     $body
        // );
        // $body = Str::replace(
        //     '<code>{batch_name}</code>',
        //     $this->bodyData['batch_name'],
        //     $body
        // );
        // $body = Str::replace(
        //     '<code>{enrollment_code}</code>',
        //     $this->bodyData['enrollment_code'],
        //     $body
        // );
        return $this->subject('Congratulations! You’re eligible for Certificate for the ' . $this->bodyData['course_name'] . ' | ' . $this->bodyData['batch_name'])->view('emails.course_completion.email',[
            'body' => $this->bodyData,  
            'name' => $this->bodyData['name'],
            'course_name' => $this->bodyData['course_name'],
            'batch_name' => $this->bodyData['batch_name'],
            'enrollment_code' => $this->bodyData['enrollment_code']
        ]);
    }
}
