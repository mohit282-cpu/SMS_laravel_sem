<?php

namespace App\Console\Commands;

use Database\Seeders\CollegeSemesterSeeder;
use Illuminate\Console\Command;

class CollegeSeedCommand extends Command
{
    protected $signature = 'college:seed {--full : Convert the entire active database into a pure Semester-System College database with grading scale, college branding, and sample semester data}';

    protected $description = 'Seed Nepal Semester-System College faculties, departments, programs, semesters, and courses';

    public function handle(): int
    {
        $this->info('Seeding Nepal Semester-System College structure...');

        if ($this->option('full')) {
            app(CollegeSemesterSeeder::class)->seedFullCollegeDatabase();
            $this->info('Full Semester-System College database setup completed successfully.');
            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => CollegeSemesterSeeder::class, '--force' => true]);
        $this->info('College semester seed completed successfully.');

        return self::SUCCESS;
    }
}
