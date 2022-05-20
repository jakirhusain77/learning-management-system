<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion as EntitiesKnowAboutLawsikhoQuestion;

class KnowAboutLawsikhoQuestion extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question' => 'Referral by a friend/ colleague/ classmate or an existing student of LawSikho',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Google Search or search through another search engine',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Emails from LawSikho',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Through your college/university',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'LawSikho\'s social media channel: Facebook, Instagram, Twitter, LinkedIn',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'LawSikho online webinars or offline events',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Through your college/ university',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Through LawSikho.com website',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'From LawSikho\'s WhatsApp or Telegram Group that I am a part of',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'At your workplace',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'From our partner channels such as Jus Scriptum, DesiKanoon, LawPutra, Katcheri.in, etc.',
        ]);
        EntitiesKnowAboutLawsikhoQuestion::factory()->create([
            'question'  => 'Other',
        ]);
    }
}
