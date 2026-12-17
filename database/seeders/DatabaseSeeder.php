<?php

namespace Database\Seeders;

use App\Models\Examination;
use App\Models\Field;
use App\Models\Mcq;
use App\Models\Subject;
use App\Models\User;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@pakmcqsbank.pk'], ['name' => 'PAKMCQSBANK Admin', 'password' => Hash::make('ChangeMe123!'), 'role' => 'admin']);
        $field = Field::firstOrCreate(['slug' => 'general'], ['name' => 'General']);
        $subjects = collect(['English', 'General Knowledge', 'Pakistan Studies', 'Islamic Studies', 'Everyday Science', 'Mathematics', 'Computer Science'])->mapWithKeys(fn ($name) => [$name => Subject::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'field_id' => $field->id])->id]);
        $exams = collect(['FPSC', 'CSS', 'PPSC', 'KPPSC', 'NTS', 'ETEA'])->mapWithKeys(fn ($name) => [$name => Examination::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id]);
        if (! Mcq::exists()) {
            $units = collect(['Pakistan Studies' => 'Pakistan Geography', 'English' => 'Grammar'])->mapWithKeys(fn ($name, $subject) => [$subject => Unit::firstOrCreate(['subject_id' => $subjects[$subject], 'slug' => Str::slug($name)], ['name' => $name])->id]);
            Mcq::create(['question' => 'Which is the capital city of Pakistan?', 'option_a' => 'Karachi', 'option_b' => 'Islamabad', 'option_c' => 'Lahore', 'option_d' => 'Peshawar', 'correct_option' => 'B', 'explanation' => 'Islamabad has been Pakistan’s capital since the 1960s.', 'field_id' => $field->id, 'subject_id' => $subjects['Pakistan Studies'], 'unit_id' => $units['Pakistan Studies'], 'examination_id' => $exams['FPSC'], 'published' => true]);
            Mcq::create(['question' => 'Choose the correct plural of “criterion”.', 'option_a' => 'criterions', 'option_b' => 'criterias', 'option_c' => 'criteria', 'option_d' => 'criteriones', 'correct_option' => 'C', 'explanation' => '“Criteria” is the plural form of “criterion”.', 'field_id' => $field->id, 'subject_id' => $subjects['English'], 'unit_id' => $units['English'], 'examination_id' => $exams['CSS'], 'published' => true]);
        }
    }
}
