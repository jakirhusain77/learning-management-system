<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Modules\Enrollment\Entities\Enrollment;

class PackageEnrollmentCreated extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private Enrollment $enrollment)
    {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('New Package Added')
        ->markdown('emails.enrollment.package.created', [
            'enrollment' => $this->enrollment
        ]);
    }
}
