<?php

namespace App\MigrationsHelpers;

use DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Modules\Topic\Entities\Topic;

class TopicMigration
{
    public function migrate()
    {
        foreach (
            DB::connection('staging')
                ->table('tbl_topic_master')
                ->orderBy('id')
                ->cursor()
            as $topic
        ) {
            try {
                $this->createTopic($topic);
                $topic = null;
            } catch (QueryException $e) {
                Log::channel('live-data-migration')->info($e->getMessage());
                unset($e);
            }
        }
    }

    private function createTopic(mixed $topic): void
    {
        Topic::query()->insert([
            'id' => $topic->id,
            'title' => $topic->topic_name,
            'created_by' => 1,
            'updated_by' => 1,
            'created_at' => $topic->added_date,
            'updated_at' => $topic->modified_date
        ]);
    }
}
