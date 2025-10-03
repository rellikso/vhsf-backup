<?php

namespace App\Console\Commands;

use App\Models\TagReel;
use App\Models\Tags;
use App\Models\TagVideo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class tagsFixing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:tags_fixing';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fixing tags containing incorrect symbols';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        set_time_limit(0);
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        $wrongTags = Tags::where('tag', 'like', '% %')
            ->orWhere('tag', 'like', '-%')
            ->orWhere('tag', 'like', '%-')
            ->orWhere('tag', 'like', '%--%')
            ->pluck('tag', 'id')
            ->toArray();

        foreach ($wrongTags as $id => $wrongTag) {
           $wrongTag = preg_replace('#-{2,}#iu', '-', preg_replace('#^[\s\-]+#iu', '', preg_replace('#[\s\-]+$#iu', '', $wrongTag)));

            if (preg_match('#\s#iu', $wrongTag)) {
                $wrongTag = preg_split('#\s+#iu', $wrongTag, -1, PREG_SPLIT_NO_EMPTY);

                foreach ($wrongTag as $item) {
                    $item = preg_replace('#^[\s\-]+#iu', '', preg_replace('#[\s\-]+$#iu', '', $item));

                    $this->fixTag($id, $item, TRUE);
                }
            } else {
                $this->fixTag($id, $wrongTag);
            }
        }
    }

    private function fixTag($id, $wrongTag, $multiple = FALSE) {
        if ($multiple === TRUE) {
            Tags::whereId($id)
                ->delete();
        } else {
            Tags::whereId($id)
                ->update([
                    'tag' => $wrongTag,
                    'slug' => DB::raw("concat('" . $wrongTag . "', '-', '" . $id . "')")
                ]);
        }

        $realTag = Tags::whereTag($wrongTag)
            ->min('id');

        $duplicateTags = Tags::whereTag($wrongTag)
            ->where('id', '!=', $realTag)
            ->pluck('id')
            ->toArray();

        if (!empty($duplicateTags)) {
            TagVideo::whereIn('tag_id', $duplicateTags)
                ->update([
                    'tag_id' => $realTag
                ]);

            TagReel::whereIn('tag_id', $duplicateTags)
                ->update([
                    'tag_id' => $realTag
                ]);

            Tags::whereIn('id', $duplicateTags)
                ->delete();
        }
    }
}
