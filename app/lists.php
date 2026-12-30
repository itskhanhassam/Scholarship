<?php
// Every option list and category page lives here. Edit this file to target another country.
const LEVELS = ['High School Freshman','High School Sophomore','High School Junior','High School Senior','College Freshman','College Sophomore','College Junior','College Senior','Graduate Student'];
const MAJORS = ['Agriculture','Architecture','Arts & Design','Business','Computer Science','Education','Engineering','English & Writing','Environmental Science','Health & Nursing','Law','Mathematics','Science','Skilled Trades','Social Sciences'];
const BACKGROUNDS = ['Women','First-generation student','Black or African American','Hispanic or Latino','Asian or Pacific Islander','Native American','Military family','Student with a disability','LGBTQ+','International student'];
const STATES = ['Alabama','Alaska','Arizona','Arkansas','California','Colorado','Connecticut','Delaware','Florida','Georgia','Hawaii','Idaho','Illinois','Indiana','Iowa','Kansas','Kentucky','Louisiana','Maine','Maryland','Massachusetts','Michigan','Minnesota','Mississippi','Missouri','Montana','Nebraska','Nevada','New Hampshire','New Jersey','New Mexico','New York','North Carolina','North Dakota','Ohio','Oklahoma','Oregon','Pennsylvania','Rhode Island','South Carolina','South Dakota','Tennessee','Texas','Utah','Vermont','Virginia','Washington','West Virginia','Wisconsin','Wyoming'];
const SORTS = ['relevant' => 'Most relevant', 'soon' => 'Nearest deadline', 'later' => 'Furthest deadline', 'high' => 'Highest amount', 'low' => 'Lowest amount'];
const AMOUNTS = ['1000', '2500', '5000', '10000', '25000'];
const GUIDE_TOPICS = ['Scholarships', 'College admissions', 'Financial aid', 'Student loans'];

// A category is a saved search with its own address, title and intro.
// States, majors, grade levels, backgrounds, months and amounts get their pages from landing.php; do not repeat them here.
const CATEGORIES = [
    'no-essay'      => ['No essay scholarships', 'Apply with a form only. No writing needed.', ['essay' => 'no']],
    'due-soon'      => ['Scholarships due soon', 'Deadlines in the next 30 days, closest first.', ['due' => '30', 'sort' => 'soon']],
    'closing-this-week' => ['Scholarships closing this week', 'Seven days or less. Start with the ones that need no essay.', ['due' => '7', 'sort' => 'soon']],
    'essay'         => ['Essay scholarships', 'Awards that ask for your writing, from short answers to full essays.', ['essay' => 'yes']],
];
