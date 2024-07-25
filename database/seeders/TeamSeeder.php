<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentBookACall\Entities\Team;

class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            [
                'title' => 'Class and Acadamic',
                'type' => 'course',
                'team_members' => null,
                'team_id' => null,
                'slug' => "class-and-acadamic",
                'organizationId' => 1,
                'description' => 'Class and Acadamic Description',
                'team_members' =>null,
                'status' => 4,
                'type' => 'course',
             ]
            // [
            //     'title' => 'Test Prep',
            //     'type' => 'course',
            //     'event_id' => 441,
            //     'subject_type' => 'course_category',
            // ],
            // [
            //     'title' => 'Operation and Technical',
            //     'type' => 'Internal_link',
            //     'event_id' => 690,
            //     'subject_type' => 'BookCallUserEvent',
            // ],
            // [
            //     'title' => 'Freelance Support',
            //     'type' => 'external_link',
            //     'event_id' => 'https://docs.google.com/document/d/1SDSjwE6A2xEI-9Rme1zysHr8qAH2aA70EaXrdJe_sSU/edit',
            //     'subject_type' => 'BookCallUserEvent',
            // ],
            // [
            //     'title' => 'Escalation and Feedback',
            //     'type' => 'Internal_link',
            //     'event_id' => 690,
            //     'subject_type' => 'BookCallUserEvent',
            // ],
            // [
            //     'title' => 'Writing Assignments',
            //     'type' => 'Internal_link',
            //     'event_id' => 690,
            //     'subject_type' => 'BookCallUserEvent',
            // ],
            // [
            //     'title' => 'Team Members with Listing option ??',
            //     'type' => null,
            //     'event_id' => 449,
            //     'subject_type' => 'BookCallUserEvent',
            // ],
            // [
            //     'title' => 'Tech Team',
            //     'type' => null,
            //     'event_id' => 450,
            //     'subject_type' => 'BookCallUserEvent',
            // ],
        ];

        foreach ($data as $item) {
            Team::create($item);
        }
    }
}
