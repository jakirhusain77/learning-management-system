<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;

class PerformanceCoachCSATFormReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'What do you feel did not go well for you in this call/ with your performance coach?',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'My performance coach did not really listen to understand my goals',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'My performance coach did not give me a clear roadmap and my weekly actionables are not clear',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'My coach was in a hurry',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'My coach did not deal with my questions and doubts effectively',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The call was repetitive, with no further value addition',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Other',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'What can we do to improve our services to you?',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'I could not understand the roadmap clearly - the coach needs to be able to explain it better',
            'parent_id' => 8
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The coach needs to assist me better in breaking down my goals into weekly actionables',
            'parent_id' => 8
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The coach did not show empathy',
            'parent_id' => 8
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The coach was not able to resolve my doubts',
            'parent_id' => 8
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'What did you find most satisfying about the call?',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'I could connect the plan to my overall career outcomes',
            'parent_id' => 13
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'My weekly action plan is very clear after the call',
            'parent_id' => 13
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The call led to increase in my motivation and confidence levels',
            'parent_id' => 13
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'My performance coach was patient and explained things very clearly, including answering my doubts',
            'parent_id' => 13
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Are there any other problems you are facing with respect to your performance coach?',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'A performance coach was not allocated to me in 7 days',
            'parent_id' => 18
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'My performance coach frequently rescheduled/cancelled the calls',
            'parent_id' => 18
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'I am not receiving a weekly call from my performance coach',
            'parent_id' => 18
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'I want to book a one-on-one slot but my performance coach is not available in the next 7 days',
            'parent_id' => 18
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The coach called me when I was not available, but after that the coach was not available despite my calling back',
            'parent_id' => 18
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Other',
            'parent_id' => 18
        ]);
    }
}
