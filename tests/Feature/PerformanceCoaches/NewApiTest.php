<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

class NewApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */

    public function test_case_for_book_slot_for_calls()
    {
        $data = [
            'startDate' => '2023-04-26',
            'startDate' => '2023-04-28',
            'email' => 'rajdeep@lawsikho.in'
        ];

        $rules = [
            'startDate' => ['required', 'date', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date', 'date_format:Y-m-d'],
            'email' => ['required', 'email', 'exists:users,email']
        ];

        $validatedData = Validator::make($data, $rules);

        $user = User::factory(['status' => User::USER_APPROVED])->create();
        Sanctum::actingAs($user);
        $currentTime = now()->format('H:i:00');

        $student = auth('student')->user();

        $performanceCoachId = PerformanceCoachStudents::where(
            'status',
            PerformanceCoachStudents::ACTIVE
        )->first();

        if (
            Carbon::make('2023-04-26')->equalTo(today()->format('Y-m-d')) &&
            Carbon::make('2023-04-28')->equalTo(today()->format('Y-m-d'))
        ) {
            $slots = PerformanceCoachSlot::query()
                ->where('start_time', '>', $currentTime)
                ->get();
        } else {
            $slots = PerformanceCoachSlot::all();
        }
        $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
            ->where(function ($builder) use (
                $validatedData,
                $performanceCoachId
            ) {
                $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->whereRaw('? BETWEEN start_date AND end_date', [
                        2023 - 04 - 26
                    ]);
            })
            ->orWhere(function ($builder) use (
                $validatedData,
                $performanceCoachId
            ) {
                $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->whereRaw('? BETWEEN start_date AND end_date', [
                        2023 - 04 - 28
                    ]);
            })
            ->get()
            ->pluck('slot_id');

        $calls = PerformanceCoachCallSchedule::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereHas('slots')
            ->whereBetween('overdue_on', [2023 - 04 - 26, 2023 - 04 - 28])
            ->select(['id', 'student_id'])
            ->with([
                'slots',
                'student' => function ($builder) {
                    $builder->select(['id', 'full_name', 'email', 'phone']);
                }
            ])
            ->get();

        $slotsFormCalls = $calls
            ->pluck(['slots'])
            ->map(function ($item) {
                return $item->pluck('id')->toArray();
            })
            ->flatten()
            ->unique();

        $bookedSlots = $slots->filter(function ($item) use ($slotsFormCalls) {
            return $slotsFormCalls->contains($item['id']);
        });

        $bookedSlotsWithStudentDetails = $bookedSlots->map(function (
            $item
        ) use ($slotsFormCalls, $performanceCoachBlockedSlot, $calls) {
            $call = $calls
                ->filter(function ($call) use ($item) {
                    return $call->slots->contains($item['id']);
                })
                ->first();

            $studentDetails = [
                'name' => $call?->student?->full_name,
                'email' => $call?->student?->email,
                'phone' => $call?->student?->phone
            ];
        });

        $response = $this->get(route('performance-coach.slots.booked'));
        $response->assertStatus(422);
    }
}
