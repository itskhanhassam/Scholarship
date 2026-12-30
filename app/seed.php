<?php
// Invented listings so the site has something to show. Every one is marked "Sample" and can be deleted in one click from /admin.
function seed_samples(PDO $pdo): void
{
    $hs = array_slice(LEVELS, 0, 4); $col = array_slice(LEVELS, 4, 4); $grad = ['Graduate Student'];
    // title, provider, amount, note, awards, days left, essay words (0 = none), levels, majors, states, backgrounds, featured, summary
    $list = [
        ['First Page Essay Award', 'Harbor Reading Trust', 1500, '', 3, 9, 300, ['High School Senior','College Freshman'], [], [], [], 1, 'Write about the first book that changed your mind.'],
        ['Five Minute Scholarship', 'Scholarship Desk', 1000, '', 1, 34, 0, [], [], [], [], 1, 'One short form, no essay, open to every grade level.'],
        ['Bridge Builders Engineering Award', 'Keystone Civil Fund', 7500, '', 2, 48, 500, $col, ['Engineering','Architecture'], [], [], 1, 'For students who want to design things people walk across.'],
        ['Night Shift Nursing Scholarship', 'Lantern Health Foundation', 5000, '', 10, 21, 250, [...$col, ...$grad], ['Health & Nursing'], [], [], 0, 'Support for nursing students who work while they study.'],
        ['Women Who Code Late', 'Terminal Society', 3000, '', 4, 62, 400, [...$hs, ...$col], ['Computer Science','Engineering','Mathematics'], [], ['Women'], 1, 'For women building software, from first script to final year.'],
        ['First in the Family Grant', 'Open Gate Foundation', 10000, '', 25, 75, 600, ['High School Senior'], [], [], ['First-generation student'], 1, 'For students who will be the first in their family to finish college.'],
        ['Lone Star Trades Award', 'Panhandle Workforce Council', 2500, '', 12, 27, 0, ['High School Senior','College Freshman'], ['Skilled Trades'], ['Texas'], [], 0, 'Covers tools and fees for welding, electrical and HVAC programs.'],
        ['Golden Coast Ocean Prize', 'Tidewater Institute', 4000, '', 2, 55, 800, [...$col, ...$grad], ['Environmental Science','Science'], ['California','Oregon','Washington'], [], 0, 'For research that helps the Pacific shoreline.'],
        ['Junior Year Head Start', 'Early Bell Fund', 1000, '', 8, 90, 250, ['High School Junior'], [], [], [], 0, 'A small award for juniors, paid when you enroll.'],
        ['Classroom Return Scholarship', 'Chalkline Teachers Fund', 6000, '', 5, 40, 500, [...$col, ...$grad], ['Education'], [], [], 0, 'For future teachers who plan to work in their home district.'],
        ['Raíces Community Scholarship', 'Raíces Fund', 2000, '', 15, 33, 350, [...$hs, ...$col], [], [], ['Hispanic or Latino'], 0, 'For Hispanic and Latino students active in their community.'],
        ['Farm Gate Agriculture Award', 'Prairie Growers Association', 3500, '', 6, 18, 0, ['High School Senior', ...$col], ['Agriculture'], ['Iowa','Kansas','Nebraska','Illinois'], [], 0, 'For students heading into farming, soil science or food systems.'],
        ['Service Families Scholarship', 'Homeport Alliance', 5000, '', 20, 66, 300, [], [], [], ['Military family'], 0, 'For children and spouses of current and former service members.'],
        ['Sketchbook Scholarship', 'Paper & Ink Collective', 1200, '', 3, 13, 0, [...$hs, ...$col], ['Arts & Design','Architecture'], [], [], 0, 'Send six pages from your sketchbook. No essay.'],
        ['Second Degree Grant', 'Ladder Education Trust', 8000, '', 4, 82, 700, $grad, [], [], [], 0, 'For graduate students changing careers.'],
        ['Access for All Award', 'Ramp & Rail Foundation', 4000, '', 10, 58, 400, [], [], [], ['Student with a disability'], 0, 'For students with a disability at any stage of study.'],
        ['Empire State Policy Fellowship', 'Hudson Civic League', 12000, '', 2, 44, 1000, [...$col, ...$grad], ['Law','Social Sciences'], ['New York'], [], 0, 'A paid summer placement plus tuition support.'],
        ['Small Shop Business Scholarship', 'Main Street Lenders', 2000, '', 5, 6, 300, ['High School Senior', ...$col], ['Business'], [], [], 0, 'For students who have run something, however small.'],
        ['Black Scholars in Science', 'Banneker Circle', 6000, '', 8, 71, 500, [...$col, ...$grad], ['Science','Mathematics','Engineering'], [], ['Black or African American'], 0, 'Supports lab fees, travel and tuition.'],
        ['Full Ride Finalists Program', 'Northfield Scholars', 60000, 'Full tuition', 3, 110, 900, ['High School Senior'], [], [], [], 1, 'Four years of tuition for three students a year.'],
        ['Always Open Micro Grant', 'Scholarship Desk', 250, '', 50, null, 0, $col, [], [], [], 0, 'Small grants for books and bus passes, reviewed monthly.'],
        ['Sunshine Writers Prize', 'Key Lime Press', 900, '', 4, 25, 750, [...$hs, ...$col], ['English & Writing'], ['Florida','Georgia'], [], 0, 'One short story, any genre.'],
        ['New Here International Award', 'Arrivals Foundation', 5000, '', 6, 95, 500, [...$col, ...$grad], [], [], ['International student'], 0, 'For international students in their first two years.'],
        ['Proof by Persistence Math Award', 'Lemma Foundation', 2500, '', 5, 37, 0, ['High School Junior','High School Senior'], ['Mathematics'], [], [], 0, 'Solve three of five problems. Show your work.'],
    ];
    $pdo->beginTransaction();
    foreach ($list as [$title, $prov, $amount, $note, $awards, $days, $words, $lv, $mj, $st, $bg, $feat, $sum]) {
        $own = $prov === 'Scholarship Desk';
        $id = seed_row($pdo, 'scholarships', [
            'slug' => slugify($title), 'title' => $title, 'provider' => $prov, 'amount' => $amount, 'amount_note' => $note, 'awards' => $awards,
            'open_date' => date('Y-m-d', strtotime('-30 days')), 'deadline' => $days === null ? null : date('Y-m-d', strtotime("+$days days")),
            'summary' => $sum, 'overview' => "$sum\n\nThis is a sample listing that shows how a scholarship page looks. Replace it with a real award from the admin area.",
            'eligibility' => "- " . ($lv ? 'You are in one of the grade levels listed on this page' : 'Open to every grade level') . "\n- " . ($st ? 'You live in ' . implode(', ', $st) : 'Open in every state') . "\n- " . ($mj ? 'You study or plan to study ' . implode(', ', $mj) : 'Any field of study'),
            'essay_required' => $words ? 1 : 0, 'essay_words' => $words, 'essay_prompt' => $words ? 'Tell us what you plan to do with your education and what has prepared you for it.' : '',
            'exclusive' => $own ? 1 : 0, 'featured' => $feat, 'is_sample' => 1, 'updated_at' => now(),
        ]);
        foreach (['level' => $lv, 'major' => $mj, 'state' => $st, 'background' => $bg] as $type => $vals) foreach ($vals as $v) seed_row($pdo, 'scholarship_tags', ['scholarship_id' => $id, 'type' => $type, 'value' => $v]);
    }
    foreach ([['Alder Ridge University','Eugene','Oregon','Public, 4-year',18400,12800,13900,1100,9200], ['Bellwater College','Burlington','Vermont','Private, 4-year',2100,54200,15800,1200,38600], ['Cedar Plains State','Wichita','Kansas','Public, 4-year',14900,9600,11200,1000,7400], ['Marlow Community College','Tampa','Florida','Community college',8700,3300,0,900,2600]] as [$n, $c, $s, $t, $stu, $tu, $h, $b, $a])
        seed_row($pdo, 'colleges', ['slug' => slugify($n), 'name' => $n, 'city' => $c, 'state' => $s, 'type' => $t, 'students' => $stu, 'tuition' => $tu, 'housing' => $h, 'books' => $b, 'average_aid' => $a, 'overview' => 'This is an invented college that shows how a college page looks.', 'is_sample' => 1, 'updated_at' => now()]);
    $pdo->commit();
}
function seed_guides(PDO $pdo): void
{
    $guides = [
        ['How to build a scholarship list that works', 'Scholarships', 'Pick awards you have a real chance of winning, and stop chasing the rest.', "Most students lose time on awards they were never eligible for. A short, honest list beats a long one.\n\n## Start with who you are\n\nWrite down your grade level, state, field of study, and any group you belong to. Each one removes other applicants from the pool.\n\n## Mix three kinds of award\n\n- Local: small amounts, few applicants\n- Specific: tied to your major, background or employer\n- National: large amounts, heavy competition\n\n## Work backward from deadlines\n\nPut every deadline in a calendar with a reminder two weeks before. Ask for recommendation letters a month ahead."],
        ['How to spot a scholarship scam', 'Scholarships', 'Real scholarships do not charge you. More warning signs inside.', "## Walk away if you see these\n\n- An application or \"processing\" fee\n- A message that you won something you never entered\n- A request for your bank login or card number\n- A guarantee that you will win\n\n## Check before you apply\n\nSearch for the provider's name with the word \"scam\". Look for past winners, a street address and published rules. If something is missing, email the provider and ask."],
        ['Write one essay, use it five times', 'Scholarships', 'A reusable structure for the prompts that keep coming up.', "Scholarship prompts repeat. Most ask about a goal, a challenge or your community.\n\n## Write the core story\n\nChoose one event. Say what happened, what you did and what changed. Keep it to 300 words.\n\n## Change the frame, not the story\n\nFor each prompt, rewrite the opening and the last paragraph so they answer the exact question. Read the provider's mission first and use it to decide which detail to keep."],
        ['Reading a financial aid offer', 'Financial aid', 'Grants, loans and work-study look alike on paper. They are not.', "## Sort every line into three groups\n\n- Money you keep: grants and scholarships\n- Money you earn: work-study\n- Money you pay back: loans\n\n## Find the real price\n\nTake the full cost of attendance and subtract only the money you keep. Compare colleges on that number.\n\n## If it is not enough\n\nYou can ask the aid office to review the offer, especially if your family's income has changed."],
        ['How to choose where to apply', 'College admissions', 'Balance your list so you end up with offers you can afford.', "## Three groups\n\n- Likely: your grades are above the college's usual range\n- Match: you are in the middle of it\n- Reach: you are below it, or almost everyone is turned down\n\n## Add a money test\n\nBefore you apply, run each college's net price calculator. A likely college you cannot afford is not a safe choice."],
        ['Borrow less: questions to ask before a loan', 'Student loans', 'Work out the monthly payment before you sign.', "## Ask the lender\n\n- Is the rate fixed or can it change?\n- When does interest start?\n- What happens if I cannot pay?\n\n## Ask yourself\n\nWhat will I owe each month after graduation, and what do people in my field earn in their first year? If the payment looks heavy, look for another scholarship or a cheaper first two years."],
    ];
    $has = $pdo->prepare('SELECT COUNT(*) FROM guides WHERE slug = ?');
    foreach ([...$guides, ...MORE_GUIDES] as $g) {
        [$t, $topic, $sum, $body] = $g; $has->execute([slugify($t)]);
        if (!$has->fetchColumn()) seed_row($pdo, 'guides', ['slug' => slugify($t), 'title' => $t, 'topic' => $topic, 'summary' => $sum, 'author' => 'Editorial team', 'body' => $body, 'faq' => $g[4] ?? '', 'created_at' => now(), 'updated_at' => now()]);
    }
}
function seed_row(PDO $pdo, string $table, array $d): int
{
    $pdo->prepare("INSERT INTO $table (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')')->execute(array_values($d));
    return (int) $pdo->lastInsertId();
}

// [title, topic, summary, body, questions]
const MORE_GUIDES = [
['How to fill out the FAFSA without getting stuck',
'Financial aid',
'What to gather, who needs an account and the mistakes that slow your aid down.',
'The FAFSA is the free form that opens the door to federal grants, work-study and federal loans. Many states and colleges use it for their own aid too, so it is worth filing even if you think your family earns too much.

## Gather these first

- Social Security numbers for you and each contributor who has one
- Records of income, bank balances and investments
- A list of the colleges you are considering

## Create accounts early

You and each contributor, usually a parent, need your own StudentAid.gov account. Identity checks can take a few days, so set the accounts up before the evening you plan to file.

## File step by step

1. Sign in at [StudentAid.gov](https://studentaid.gov/) and choose the form for the right school year
2. Answer the student questions and invite your contributor
3. Give consent for tax information to be transferred. Without it you cannot get federal aid
4. Add every college you might attend, even before you are accepted
5. Sign, submit and save the confirmation

## Mistakes that cost time

- Filing for the wrong school year
- Leaving the contributor section unfinished
- Missing your state\'s deadline, which can be months before the federal one

## After you submit

Read the summary you get back and correct any errors. Each college then sends its own aid offer. Our guide to [reading a financial aid offer](/guides/reading-a-financial-aid-offer) shows how to compare them.',
'Q: Does it cost anything to file the FAFSA?
A: No. The official form at StudentAid.gov is free. Leave any site that asks for a payment.
Q: Do I have to file every year?
A: Yes. Aid is awarded one school year at a time, so you file again for each year you are enrolled.
Q: Should I file if my family earns a lot?
A: Yes. Some colleges and scholarships require it even for aid that is not based on need, and it is needed for federal loans.'],
['How to ask for a scholarship recommendation letter',
'Scholarships',
'Who to ask, when to ask and what to send so the letter says something useful.',
'A strong letter gives a judge evidence they cannot get from your grades. The person writing it can only do that if you make it easy.

## Choose someone who has seen you work

Pick the teacher, coach or manager with a specific story about you over the one with the most impressive title. Check the rules first, since some awards exclude relatives.

## Ask a month ahead

Ask in person or in a short, polite email. Give them an easy way to say no: a reluctant letter helps nobody.

## Send one page of facts

- The scholarship name, what it rewards and the deadline
- Two or three things you did in their class or team
- Your goal, in one sentence
- How to submit the letter

## Follow up once, then say thank you

Send one reminder a week before the deadline. When the result arrives, tell them, whether or not you won.',
'Q: Can I reuse a letter for several scholarships?
A: Often, yes. Ask the writer for a general version and check that each provider accepts letters that are not addressed to them.
Q: Can a family member write my letter?
A: Most providers do not accept letters from relatives. Ask a teacher, employer, coach or community leader.'],
['Subsidized or unsubsidized loans: what is the difference?',
'Student loans',
'One charges no interest while you study. Take that one first.',
'Both are federal loans for students with a fixed interest rate. The difference is who covers the interest while you are in school.

## Subsidized loans

These are for undergraduates with financial need. The government pays the interest while you are enrolled at least half-time and during the grace period after you leave.

## Unsubsidized loans

These do not depend on need. Interest starts the day the money is paid out. If you do not pay it while studying, it is added to what you owe.

## The order to borrow in

1. Grants and scholarships, which you never repay
2. Work-study
3. Subsidized federal loans
4. Unsubsidized federal loans
5. Private loans, only after comparing rates and terms

Try your numbers in the [student loan calculator](/tools/student-loan-calculator) before you accept anything.',
'Q: Do I have to accept the full loan amount I am offered?
A: No. You can accept part of it or turn it down. Ask the financial aid office how to change the amount.
Q: Can graduate students get subsidized loans?
A: No. Direct Subsidized Loans are only for undergraduates.'],
['Can you lose a scholarship after you win it?',
'Scholarships',
'Renewal rules, credit minimums and how to protect the money you already won.',
'Yes. Many awards continue only while you meet certain conditions. Read them on the day you accept, not the day you get a warning.

## The usual conditions

- A minimum GPA
- A full-time course load
- Staying in the same major or college
- A yearly renewal form or thank-you letter

## Before you drop a class or change major

Ask the provider in writing what will happen to the award. Going under the credit minimum for one term is one of the easiest ways to lose it.

## If you fall short

Contact the provider before they contact you. Explain what happened, what has changed and what you are asking for. Some offer a probation term or an appeal.

## Tell your college about outside awards

Colleges must count outside scholarships in your aid package, and some lower their own grant in response. Ask whether they can reduce your loans first.',
'Q: Are scholarships taxed?
A: In the United States, money used for tuition, fees and required books in a degree program is generally tax-free. Money used for room, board or travel generally counts as income. Check IRS guidance or ask a tax professional about your case.
Q: What does renewable mean?
A: The award can be paid again in later years if you keep meeting its conditions. A one-time award is paid once.'],
];
