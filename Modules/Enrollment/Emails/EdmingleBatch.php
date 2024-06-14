<?php

namespace Modules\Enrollment\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class EdmingleBatch extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(private $existingBatchCount,private $remove,private $batchCreated,private $enrollmentCount)
    {
        //
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->markdown('emails.enrollment.edminglebatch', [
            'existingBatchCount' => $this->existingBatchCount,
            'remove' => $this->remove,
            'batchCreated'=>$this->batchCreated,
            'enrollmentCount'=>$this->enrollmentCount
        ])->subject('Multiple Student Batch Migration');
    }
}
