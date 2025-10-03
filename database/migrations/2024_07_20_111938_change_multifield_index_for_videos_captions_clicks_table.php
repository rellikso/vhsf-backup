<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChangeMultifieldIndexForVideosCaptionsClicksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `videos_captions_clicks` DROP INDEX `videos_enhanced_thumbs_clicks_video_id_caption_fields_index`, ADD UNIQUE `videos_enhanced_thumbs_clicks_video_id_caption_fields_index` (`video_id`, `caption`, `second`) USING BTREE");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `videos_captions_clicks` DROP INDEX `videos_enhanced_thumbs_clicks_video_id_caption_fields_index`, ADD UNIQUE `videos_enhanced_thumbs_clicks_video_id_caption_fields_index` (`video_id`, `caption`) USING BTREE");
    }
}
