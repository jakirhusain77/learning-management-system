<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentNationalBooksDispatchAtNightEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public $studentsWithoutAddress,
        public $filePath
    ) {
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('')
            ->view('emails.enrollment.national-books-dispatch')
            ->with([
                'studentsWithoutAddress' => $this->studentsWithoutAddress
            ])
            ->attachFromStorageDisk('s3', $this->filePath);
    }
}
