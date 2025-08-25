<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EmailTemplate;

class EmailTemplateSeeder extends Seeder
{
    public function run()
    {
        EmailTemplate::updateOrCreate(
            ['title' => 'Exclusive Account Notification'],
            ['content' => 'This is a default email template for exclusive accounts.']
        );
    }
}
