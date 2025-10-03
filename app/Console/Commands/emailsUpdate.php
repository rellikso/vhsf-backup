<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class emailsUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:emails_update {old_domain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Updating users emails from dev to live';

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
     *
     * @return int
     */
    public function handle()
    {
        exit;

        $oldDomain = $this->argument('old_domain');
        $newDomain = 'transferred.' . preg_replace('#https?://#u', '', env('APP_URL'));;

        $users = User::where('email', 'LIKE', '%' . $oldDomain)
            ->get();

        foreach ($users as $user) {
            $oldEmail = trim($user->email);
            $oldPassword = $user->password;

            $newEmail = str_replace($oldDomain, $newDomain, $oldEmail);
            $newPassword = Hash::make($newEmail);

            $user->email = $newEmail;
            $user->password = $newPassword;

            $user->save();
        }
    }
}
