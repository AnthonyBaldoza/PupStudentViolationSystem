<?php

namespace Database\Seeders;

use App\Models\ViolationCategory;
use Illuminate\Database\Seeder;

/**
 * The school's list of serious offenses (17 items), copied from the handbook text.
 *
 * Safe to run more than once: a category that already exists (same name) is left
 * exactly as it is, so edits made by the Admin on the Violation Categories page
 * are never overwritten. Sanctions are not stored here on purpose.
 */
class ViolationCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Truancy',
                'Leaving the campus/classroom without permission during school hours; cutting classes; gallivanting; leaving the residence in school gear but not reporting to class.'],
            ['Vandalism',
                'Writing on walls, tables, chairs, etc.; spoiling or destroying school property; destroying notices of the school/bulletin boards, displays; littering on campus.'],
            ['Forgery',
                'Tampering with, falsifying or causing the falsification of letters/signatures in the Report Cards and of any official documents like registration cards, Transcript of Records, ID, Certifications and other documents of similar nature or purpose.'],
            ['Insubordination to School Authorities',
                'Instigating others to insubordination; provoking incidents harmful to the good name of the school; propagating false orders; acts of defiance against teachers and school authorities.'],
            ['Dishonesty (cheating and plagiarism)',
                'Cheating during any examination, quiz or test and plagiarism in connection with any academic work; direct or indirect involvement in examination leakage; copying from another\'s examination papers or allowing another to copy from one\'s examination paper; having somebody else take the examination for him (both are liable); passing off as one\'s own work any assigned report, term paper, case analysis, reaction paper and the like copied from another; connivance with other students to change the answers into correct ones while checking the paper.'],
            ['Verbal Abuse',
                'Insulting others; calling others derogatory names; swearing (use of absence or propaganda language).'],
            ['Carrying deadly weapons',
                'Carrying any deadly weapons, such as firearms, explosives, icepicks, knives and the like within the University premises.'],
            ['Possession or use of prohibited drugs',
                null],
            ['Brawls',
                'Brawls on campus or at off-campus school functions.'],
            ['Theft or damage to property',
                'Theft or damage to property of the University or of an individual person.'],
            ['Gambling',
                'Gambling, betting, playing cards even for fun, or similar engagement in any game of chance within the school premises.'],
            ['Smoking, drunkenness or intoxication',
                'Smoking, drunkenness or being in school in a state of intoxication.'],
            ['Deliberate disruption of school activity',
                'Deliberate disruption of an academic function or school activity which tends to put any member of the faculty, administration or non-teaching staff in ridicule or contempt.'],
            ['Hazing',
                'Hazing in all organizations.'],
            ['Bribery or extortion',
                null],
            ['Scandalous display of affection',
                null],
            ['Other acts unbecoming of a high school student',
                'Such other acts unbecoming of a high school student as may hereinafter be determined by the University authorities.'],
        ];

        foreach ($categories as [$name, $description]) {
            ViolationCategory::firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => true],
            );
        }

        // "Others": the reporter writes what the violation was.
        ViolationCategory::firstOrCreate(
            ['name' => 'Others'],
            [
                'description' => 'A violation that is not in the list. The reporter writes what it was.',
                'is_active' => true,
                'is_other' => true,
            ],
        );
    }
}