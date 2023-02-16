<?php

namespace Modules\Class\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use MacsiDigital\API\Support\Authentication\JWT;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassParticipants;
use Modules\Student\Entities\Student;

class SyncClassParticipants implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected ClassOccurranceDate $classOccurrenceDate
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        if (is_null($this->classOccurrenceDate->occurrence_id)) {
            $meetingId = $this->classOccurrenceDate->classes->zoom_id;

            $participantsRequest = Http::withToken(
                $this->createZoomAuthToken()
            )->get(
                "https://api.zoom.us/v2/report/meetings/{$meetingId}/participants?page_size=300"
            );

            $zoomMeetingParticipants = collect($participantsRequest->json());

            $classParticipants =
                $this->classOccurrenceDate->classes->classParticipants;

            // Zoom only returns 300 max participants, so we need to iterate over all records
            if (!empty($zoomMeetingParticipants['next_page_token'])) {
                $this->updateTheNextPageParticipants(
                    $meetingId,
                    $classParticipants,
                    $zoomMeetingParticipants['next_page_token']
                );
            }

            if (!empty($zoomMeetingParticipants['participants'])) {
                foreach (
                    $zoomMeetingParticipants['participants']
                    as $participant
                ) {
                    $this->updateClassParticipantsWithZoomData(
                        $meetingId,
                        $classParticipants,
                        $participant,
                        $this->classOccurrenceDate
                    );
                }
            }
        } else {
            $meetingId = $this->classOccurrenceDate->uuid;

            $participantsRequest = Http::withToken(
                $this->createZoomAuthToken()
            )->get(
                "https://api.zoom.us/v2/report/meetings/{$meetingId}/participants?page_size=300"
            );

            $zoomMeetingParticipants = collect($participantsRequest->json());

            $classParticipants = $this->classOccurrenceDate->classes->classParticipants->where(
                'classDate',
                $this->classOccurrenceDate->class_start
            );

            // Zoom only returns 300 max participants, so we need to iterate over all records
            if (!empty($zoomMeetingParticipants['next_page_token'])) {
                $this->updateTheNextPageParticipants(
                    $meetingId,
                    $classParticipants,
                    $zoomMeetingParticipants['next_page_token']
                );
            }

            if (isset($zoomMeetingParticipants['participants'])) {
                foreach (
                    $zoomMeetingParticipants['participants']
                    as $participant
                ) {
                    $this->updateClassParticipantsWithZoomData(
                        $meetingId,
                        $classParticipants,
                        $participant,
                        $this->classOccurrenceDate
                    );
                }
            }
        }

        $this->classOccurrenceDate->zoom_sync = ClassOccurranceDate::SUCCESS;
        $this->classOccurrenceDate->save();
        ClassParticipants::query()
            ->where('class_id', $this->classOccurrenceDate->classes->id)
            ->where('is_attended', ClassParticipants::PENDING)
            ->update(['is_attended' => ClassParticipants::ABSENT]);
    }

    /**
     * @return string
     */
    public function createZoomAuthToken(): string
    {
        return JWT::generateToken(
            [
                'iss' => config('services.zoom.client_key'),
                'exp' => strtotime('+1 minute')
            ],
            config('services.zoom.client_secret')
        );
    }

    /**
     * @param $meetingId
     * @param $classParticipants
     * @param $nextPageToken
     * @return void
     */
    private function updateTheNextPageParticipants(
        $meetingId,
        $classParticipants,
        $nextPageToken
    ): void {
        $participantsRequest = Http::withToken(
            $this->createZoomAuthToken()
        )->get(
            "https://api.zoom.us/v2/report/meetings/{$meetingId}/participants?page_size=300&next_page_token={$nextPageToken}"
        );

        $zoomMeetingParticipants = collect($participantsRequest->json());

        foreach ($zoomMeetingParticipants['participants'] as $participant) {
            $this->updateClassParticipantsWithZoomData(
                $meetingId,
                $classParticipants,
                $participant,
                $this->classOccurrenceDate
            );
        }

        if (!empty($zoomMeetingParticipants['next_page_token'])) {
            $this->updateTheNextPageParticipants(
                $meetingId,
                $classParticipants,
                $zoomMeetingParticipants['next_page_token']
            );
        }
    }

    /**
     * @param $meetingId
     * @param $classParticipants
     * @param $participant
     * @param $classOccurrenceDate
     * @return void
     */
    protected function updateClassParticipantsWithZoomData(
        $meetingId,
        $classParticipants,
        $participant,
        $classOccurrenceDate
    ): void {
        $studentParticipant = $classParticipants
            ->where('email', '=', $participant['user_email'])
            ->first();
        if ($studentParticipant) {
            $studentParticipant->update([
                'zoom_meetng_id' => $meetingId,
                'zoom_user_id' => $participant['user_id'],
                'join_time' => $participant['join_time'],
                'leave_time' => $participant['leave_time'],
                'duration' => $participant['duration'],
                'is_attended' => 'Y'
            ]);
        } else {
            $student = Student::query()
                ->where('email', $participant['user_email'])
                ->first();
            if ($student) {
                ClassParticipants::query()->create([
                    'student_id' => $student->id,
                    'name' => $student->full_name,
                    'email' => $participant['user_email'],
                    'class_id' => $classOccurrenceDate->class_id,
                    'zoom_meetng_id' => $meetingId,
                    'zoom_user_id' => $participant['user_id'],
                    'join_time' => $participant['join_time'],
                    'leave_time' => $participant['leave_time'],
                    'is_attended' => 'Y',
                    'duration' => $participant['duration'],
                    'classDate' => $classOccurrenceDate->class_start
                ]);
            }
        }
    }
}
