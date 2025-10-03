<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class usersSlugsFixes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:users_slugs_fixes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix incorrect users slugs';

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

        $users = User::whereRaw('slug NOT REGEXP "[1-9][0-9]?$"')
            ->get();

        foreach ($users as $user) {
            $user->slug = Str::slug($user->username);

            if (!preg_match('/[a-z]/iu', $user->slug))
                $user->slug = Str::slug($user->username, '-', 'zh');

            $user->saveOrFail();

            $userId = $user->id;
            $user->slug .= '-' . $userId;

            $user->saveOrFail();
        }
    }
}
