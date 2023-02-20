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
                'Please help us understand why the evaluator\'s feedback is not satisfoctory',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The feedback of the evaluator is vague, inadequate or generic',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'I do not know how I can improve/ there is insufficient feedback given by the evaluator',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'I did not learn anything new from the evaluation',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The feedback largely suggested cosmetic changes only, no substantial value was added',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The feedback on the evaluated file is legally wrong',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluated file was received too late (i.e. beyond the promised 7 day period)',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluated file and the feedback session taken by evaluator did not match',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluator has not applied his or her mind and blindly gave me high marks',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluation demotivated me instead of helping me to improve',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Any other reason',
            'parent_id' => 1
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'Please let us know how we can make your experience better. ',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'My mistakes need to be more specifically identified',
            'parent_id' => 12
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'How I can improve needs to be explained more clearly',
            'parent_id' => 12
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Feedback needs to be provided faster',
            'parent_id' => 12
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Any other reason',
            'parent_id' => 12
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'Please help us understand what was valuable about the evaluator\'s feedback on your last assignment',
            'parent_id' => null
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluator\'s comments really helped me in understanding the skill better',
            'parent_id' => 17
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'I now know my strengths and weaknesses in real life much better',
            'parent_id' => 17
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'The evaluation was received timely',
            'parent_id' => 17
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' =>
                'The evaluation not only helped in identifying mistakes but also how to improve',
            'parent_id' => 17
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'My motivation and confidence has increased',
            'parent_id' => 17
        ]);
        PerformanceCoachCSATFormReason::factory()->create([
            'question' => 'Any other reason',
            'parent_id' => 17
        ]);
    }
}
