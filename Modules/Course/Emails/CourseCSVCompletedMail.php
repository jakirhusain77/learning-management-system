<?php

namespace Modules\Course\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CourseCSVCompletedMail extends Mailable
{
    use Queueable, SerializesModels;
    public $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject($this->data['subject2'])->view('emails.csv.export.csv_export_completed')->with('data', $this->data);
    }
}
    // public function export(Request $request)
    // {
    //     UserCSVDownloadStart::dispatch(
    //         $request?->user(),
    //         $request?->all(),
    //         $data['data'] ?? []
    //     )->onQueue('default_medium');

    //     return apiResponse('', 'Users Csv file exporting started');
        // return Excel::download(new User,'user.xlsx');
    // use Queueable, SerializesModels;

    // public $data;

    // public function __construct($data)
    // {
    //     $this->data = $data;
    // }

    // public function build()
    // {
    //     return $this->subject('Your Course CSV Export is Ready')
    //         ->view('emails.course_csv_completed')
    //         ->with('data', $this->data);
    // }
