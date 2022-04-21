<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;

class ClassCSATFormReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ClassCSATFormReason::factory()->create();
        ClassCSATFormReason::factory()->create([
            'question' => 'Please help us understand how we can improve your experience of attending classes further and make it superlative.',
            'parent_id' => null
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Classes need to be shorter',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty needs to not get distracted or go off topic and stick to the point',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty needs to have a better grip of the subject',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Communication about class needs to be sharper',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'The class needs to be more practical',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty needs to be more energetic and excited',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'The class is too basic for me - more advanced topics need to be taught',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'I could not understand what was taught - content needs to be simplified further with more everyday examples',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Class needs to be more interactive',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Other',
            'parent_id' => 1
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'We are sorry to hear that your experience did not match your expectations. Please help us in understanding where we fell short so that we can ensure immediate measures to improve your overall experience',
            'parent_id' => null
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Class was very boring or it was not at all interactive',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Class teaching was too basic  and I did not learn anything new',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'I could not connect the content of the class with success in my career',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Class was too long and I expect shorter and more pointed classes',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'The faculty did not have a grip of the subject and was not comfortable teaching',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty was exhausted and tired and not energetic at all',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'There was too much covered in the class and I could not follow it',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'This class was held outside the promised schedule of 8 pm on weekdays/Saturdays or on Sundays',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'This class was suddenly rescheduled',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty gave incorrect information',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'My questions were not answered by the faculty',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'This class was not well structured and we were randomly jumping between topics',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Other',
            'parent_id' => 12
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'What did you find most valuable in your experience so far?',
            'parent_id' => null
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'The class was very exciting - I learnt a lot plus I could connect it to my career outcomes',
            'parent_id' => 26
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty simplified the topic and explained very well',
            'parent_id' => 26
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty was patient and answered doubts',
            'parent_id' => 26
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Faculty was very energetic',
            'parent_id' => 26
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Class was very practical and I learned a few new things',
            'parent_id' => 26
        ]);
        ClassCSATFormReason::factory()->create([
            'question'  => 'Other',
            'parent_id' => 26
        ]);
    }
}
