<?php

declare(strict_types=1);

/**
 * English catalog: the same keys as lang/pl.php. A key missing here falls back to the Polish text.
 * Plural forms: `one` / `other`, chosen by the `count` parameter.
 */
return [
    'meta' => [
        'ogImageAlt' => 'KOMOREBI: a journal and calendar for your bonsai, next to a week of care tasks in the schedule',
    ],

    'chrome' => [
        'brandHome' => 'KOMOREBI, home page',
        'skipToContent' => 'Skip to content',
        'toasts' => 'Messages',
        'search' => [
            'label' => 'Search specimens',
            'placeholder' => 'Search a specimen or style (e.g. Pinus thunbergii)',
        ],
        'nav' => [
            'main' => 'Main navigation',
            'collection' => 'My collection',
            'clinic' => 'Clinic',
            'studio' => 'Styling studio',
            'schedule' => 'Schedule',
            'keepers' => 'Keepers',
        ],
        'bottomNav' => [
            'label' => 'Mobile navigation',
            'collection' => 'Collection',
            'studio' => 'Studio',
            'home' => 'Home',
        ],
        'auth' => [
            'login' => 'Log in',
            'register' => 'Sign up',
        ],
        'footer' => [
            'lead' => 'A journal and calendar for your bonsai: a card for every tree, today\'s tasks and a hint when the leaves wilt.',
            'appHeading' => 'After logging in',
            'guideHeading' => 'On the home page',
            'risk' => 'Drying-out risk check',
            'causes' => 'Why bonsai dry out',
            'rescue' => 'First aid',
            'styles' => 'Styling forms',
            'faq' => 'Questions about the app and care',
            'bottom' => 'Educational project: the specimens in the collection are demo data.',
            'photos' => 'Photo credits',
            'photosLead' => 'Photos from Wikimedia Commons, cropped and resized. Each link leads to the original.',
        ],
        'authPanel' => [
            'imageAlt' => 'Ink drawing: a bonsai pine in a shallow pot on handmade paper',
            'lead' => 'Sunlight filtering through leaves. This is where you keep the journal of your trees.',
            'collectionTitle' => 'Collection.',
            'collectionText' => 'A card for every tree with photos and a care log.',
            'scheduleTitle' => 'Schedule.',
            'scheduleText' => 'Watering, feeding and pruning planned over the coming days.',
            'clinicTitle' => 'Clinic.',
            'clinicText' => 'Upload a photo of your tree and the scanner points to the likely cause of wilting and the rescue steps.',
        ],
        'theme' => [
            'dark' => 'Dark theme',
            'unknown' => 'Unknown theme.',
            'system' => 'Theme follows your system settings.',
            'darkOn' => 'Dark theme on.',
            'lightOn' => 'Light theme on.',
        ],
        'language' => [
            'label' => 'Language',
            'unknown' => 'Unknown language.',
        ],
        'userMenu' => [
            'trigger' => 'Account menu: {name}',
            'login' => 'Login: {login}',
            'profile' => 'Profile',
            'admin' => 'Administration',
            'logout' => 'Log out',
        ],
    ],

    'errors' => [
        'code' => 'Error {code}',
        'pageTitle' => 'Error {code} | KOMOREBI',
        'generic' => [
            'title' => 'Something went wrong',
        ],
        'sessionExpired' => 'Your session has expired. Please log in again.',
        '401' => [
            'message' => 'You need to log in to do this. Log in and try again.',
        ],
        '403' => [
            'message' => 'This part of the app is available to administrators only.',
        ],
        '404' => [
            'pageTitle' => 'Page not found | KOMOREBI',
            'title' => 'This page does not exist',
            'message' => 'There is no page at this address.',
            'hint' => 'Check the address or go back to your collection if you are looking for a specific specimen.',
        ],
        '419' => [
            'message' => 'The form session has expired. Refresh the page and try again.',
        ],
        '500' => [
            'pageTitle' => 'Server error | KOMOREBI',
            'title' => 'Something went wrong on our side',
            'message' => 'We could not finish this operation. Please try again in a moment.',
        ],
        '503' => [
            'pageTitle' => 'Service temporarily unavailable | KOMOREBI',
            'title' => 'The database is not responding right now',
            'message' => 'We cannot read accounts or save changes at the moment. Please try again in a moment.',
        ],
        'toCollection' => 'Go to collection',
        'toHome' => 'Home page',
    ],

    'auth' => [
        'tabs' => [
            'label' => 'Choose a form',
            'login' => 'Log in',
            'register' => 'New account',
        ],
        'field' => [
            'login' => 'Login',
            'name' => 'First name',
            'email' => 'Email address',
            'password' => 'Password',
            'passwordRepeat' => 'Repeat password',
            'terms' => 'Consent',
        ],
        'login' => [
            'pageTitle' => 'Log in | KOMOREBI',
            'title' => 'Log in to your bonsai journal',
            'lead' => 'After logging in you will see the trees that need water and the care planned for today.',
            'summaryLead' => 'Not logged in.',
            'identifier' => 'Login or email address',
            'identifierRequired' => 'Enter your login or email address.',
            'passwordRequired' => 'Enter your password.',
            'submit' => 'Log in',
            'resend' => 'Send the activation link again',
            'demo' => 'Demo account: login {login}, password {password}.',
            'missing' => 'Enter your login or email address and your password.',
            'throttled' => [
                'one' => 'Too many failed login attempts. Try again in {count} minute.',
                'other' => 'Too many failed login attempts. Try again in {count} minutes.',
            ],
            'invalid' => 'Incorrect login or password.',
            'blocked' => 'This account has been blocked by an administrator.',
            'unverified' => 'Confirm your email address first: click the link in the message we sent after you signed up.',
        ],
        'register' => [
            'pageTitle' => 'Create an account: bonsai journal and calendar | KOMOREBI',
            'pageDescription' => 'One form creates your account: login, first name, email and password. Activate it with the link from the email, valid for 24 hours, and add your first tree right away.',
            'errorPageTitle' => 'New account | KOMOREBI',
            'title' => 'Create your bonsai journal account',
            'lead' => 'One form, then an activation link by email, valid for 24 hours. After logging in you keep a collection of up to 12 trees with a care log and a schedule.',
            'summaryLead' => 'The account was not created.',
            'passwordNote' => 'For security reasons the password is not kept. Enter it again in both fields.',
            'lowercaseHint' => 'Your login will be saved in lowercase:',
            'loginHint' => 'Unique, 3–30 characters: letters without diacritics, digits, dot, _ or -. Case does not matter.',
            'emailPlaceholder' => 'you@example.com',
            'passwordHint' => '8 to 128 characters. We store only a hash of the password (Argon2id), never the password itself.',
            'experience' => 'Bonsai experience',
            'levels' => [
                'beginner' => ['title' => 'Beginner', 'text' => 'First tree in the collection'],
                'enthusiast' => ['title' => 'Enthusiast', 'text' => '2–5 years of experience'],
                'master' => ['title' => 'Master', 'text' => 'Over 5 years of practice'],
            ],
            'species' => 'Species in your collection',
            'speciesOptional' => '(optional, you can pick several)',
            'speciesOptions' => [
                'pinus' => 'Pine (Pinus)',
                'acer' => 'Japanese maple (Acer)',
                'juniperus' => 'Juniper (Juniperus)',
                'ficus' => 'Ficus ginseng',
                'ulmus' => 'Chinese elm (Ulmus)',
            ],
            'terms' => 'I understand that KOMOREBI is an educational project and account data is stored on this demo server.',
            'submit' => 'Create account',
            'mailFailed' => 'The account was created, but the email could not be sent. Send the link again in a moment.',
        ],
    ],

    'validation' => [
        'name' => 'Enter your first name (2 to 60 characters).',
        'password' => 'The password must be 8 to 128 characters long.',
        'passwordRepeat' => 'The passwords do not match.',
        'terms' => 'Tick this box to create an account.',
        'login' => [
            'invalid' => 'The login must be 3–30 characters: letters without diacritics, digits, dot, _ or -, starting with a letter.',
            'taken' => 'This login is already taken. Choose another one.',
        ],
        'email' => [
            'invalid' => 'Enter a valid email address.',
            'taken' => 'An account with this email address already exists. Log in or use a different address.',
        ],
        'check' => [
            'missing' => 'Enter a login or email address to check.',
            'invalid' => 'Invalid value to check.',
            'tooMany' => 'Too many checks. Wait a moment.',
        ],
    ],

    'verify' => [
        'resendMissing' => 'Enter the login or email address of the account.',
        'resendFailed' => 'The message could not be sent. Please try again in a moment.',
        'resendDone' => 'If the account is waiting for confirmation, we have sent a new link. You can request another one after a minute.',
        'confirmed' => 'Email address confirmed. Log in to get started.',
        'alreadyConfirmed' => 'This address is already confirmed. Log in.',
        'sent' => [
            'title' => 'Check your inbox',
            'lead' => 'We sent an activation link to {email}. Open the message and click {action}, then log in.',
            'action' => 'Confirm email address',
            'step1' => 'The link works for 24 hours and can be used once.',
            'step2' => 'No message? Check your spam or promotions folder.',
            'step3' => 'Logging in is blocked until the address is confirmed.',
            'resend' => 'Nothing arrived? Send the link again',
        ],
        'resend' => [
            'title' => 'Send the link again',
            'lead' => 'Enter the login or email address of the account waiting for confirmation. We will send a new activation link.',
            'submit' => 'Send activation link',
        ],
        'expired' => [
            'title' => 'The link has expired',
            'lead' => 'An activation link works for 24 hours. Send a new one to {email} and the previous link will stop working.',
            'resend' => 'Send a new link',
        ],
        'invalid' => [
            'title' => 'The link does not work',
            'lead' => 'This link is invalid or no longer active. If your address is already confirmed, simply {login}. Otherwise send a new link.',
            'loginLink' => 'log in',
        ],
        'devMail' => 'Development environment: messages do not leave the server, they land in the {mailpit} test inbox.',
    ],

    'home' => [
        'meta' => [
            'title' => 'Bonsai care: a journal and calendar of care tasks | KOMOREBI',
            'description' => 'A journal and calendar for your bonsai: a card for every tree, today\'s tasks and a hint when the leaves wilt. The photo scanner points to the cause and the first steps.',
        ],
        'schema' => [
            'description' => 'A journal and calendar for your bonsai: a card for every tree, today\'s tasks and a hint when the leaves wilt.',
            'operatingSystem' => 'Web browser',
            'features' => [
                'Tree card: species, style, age, pot, photos and care log (up to 12 trees)',
                'Schedule: watering, misting, feeding and wire checks planned for the week',
                'Clinic: photo assessment of a tree (drought, overwatering, pests, nutrient deficiency) with result confidence and steps',
                'Styling studio: a 3D model of your tree built from its photo, bending and trimming branches, tips and a plan in the schedule',
                'Optional soil moisture sensor (ESP32)',
            ],
        ],
        'hero' => [
            'title' => 'Bonsai grow for years. {em} should keep up.',
            'titleEm' => 'Your notes',
            'lead' => 'KOMOREBI is a bonsai keeper\'s journal. You add a tree with one form: species, style, age, pot and a photo. The schedule plans watering, misting and feeding over the coming days, and when the leaves wilt you upload a photo in the Clinic and get the likely cause with rescue steps.',
            'openCollection' => 'Open collection',
            'checkRisk' => 'Check the risk',
            'imageAlt' => 'Old juniper bonsai with a twisted trunk against a pale wall',
        ],
        'inside' => [
            'title' => 'See at once which tree is waiting',
            'lead' => 'The collection puts the trees that need something today at the top. You log the care with one click.',
            'points' => [
                'water' => ['title' => 'Who needs water', 'text' => 'Soil moisture for every tree and the date it was last watered.'],
                'week' => ['title' => 'What is due this week', 'text' => 'Watering, misting, feeding and wire checks laid out by day.'],
                'photo' => ['title' => 'What is wrong with it', 'text' => 'A photo of the leaves in the Clinic gives the likely cause and rescue steps.'],
            ],
            'caption' => 'This is the account after the first login: four sample trees are waiting for you to try out.',
            'collectionAlt' => 'Collection screen: trees to water at the top, upcoming care next to them',
            'scheduleAlt' => 'Schedule on a phone: the week and today\'s tasks',
        ],
        'tools' => [
            'navLabel' => 'App tools',
            'guestTitle' => 'After logging in',
            'userTitle' => 'Your tools',
            'collection' => 'Collection',
            'collectionText' => 'specimen card and care history',
            'schedule' => 'Schedule',
            'scheduleText' => 'tasks for today and the coming days',
            'clinic' => 'Clinic',
            'clinicText' => 'photo assessment and rescue steps',
            'studio' => 'Studio',
            'studioText' => 'a 3D model of your tree from a photo, for trial cuts and bends',
        ],
        'risk' => [
            'eyebrow' => 'Risk check',
            'title' => 'What harms your tree the most?',
            'aside' => 'Pick the species, soil, watering habit and spot. The result is the sum of points for each of the four factors: an estimate for comparing setups, not a diagnosis.',
            'factors' => [
                'species' => 'Species',
                'substrate' => 'Soil',
                'watering' => 'Watering',
                'light' => 'Spot',
            ],
            'options' => [
                'species' => [
                    'pinus-thunbergii' => ['title' => 'Japanese black pine'],
                    'ulmus-parvifolia' => ['title' => 'Chinese elm'],
                    'ficus-retusa' => ['title' => 'Ficus'],
                ],
                'substrate' => [
                    'akadama' => ['title' => 'Pure akadama', 'hint' => 'Holds water, breaks down over time'],
                    'akadama-kiryu' => ['title' => 'Akadama and kiryu (7:3)', 'hint' => 'Balanced drainage'],
                    'universal' => ['title' => 'All-purpose potting soil', 'hint' => 'Compacts and suffocates roots'],
                ],
                'watering' => [
                    'weekly' => 'Once a week, by the calendar',
                    'dry-top' => 'When the top layer dries out',
                    'daily' => 'Every day',
                ],
                'light' => [
                    'south' => 'Bright spot behind a south-facing window',
                    'east' => 'East-facing windowsill',
                    'terrace' => 'Terrace in partial shade',
                ],
            ],
            'result' => 'Result',
            'unit' => 'pts out of 100',
            'progressLabel' => 'Risk check result in points',
            'noscript' => 'Without JavaScript you see the result for the default settings.',
            'submit' => 'Describe the symptoms in the Clinic',
            'script' => [
                'levels' => [
                    'low' => 'Low risk',
                    'mid' => 'Moderate risk',
                    'high' => 'High risk',
                ],
                'points' => '{score} pts',
                'stressLead' => 'Main stress factors: {notes}',
                'noStress' => 'No significant stress factors: the care settings are well matched.',
                'actionLead' => 'Recommended action: {action}',
                'actions' => [
                    'weekly' => ['title' => 'water when the tree needs it', 'text' => 'Check the moisture with a bamboo stick. Water thoroughly only when the top centimetre of soil has dried.'],
                    'daily' => ['title' => 'water less often', 'text' => 'Daily watering floods the roots. Water only when the top centimetre of soil has dried out, and empty the drip tray.'],
                    'universal' => ['title' => 'repot into mineral soil', 'text' => 'In spring, repot the tree into an akadama and kiryu mix (7:3). The roots get oxygen and water spreads evenly.'],
                    'ok' => ['title' => 'keep your current care', 'text' => 'The settings are good. Keep checking moisture with a stick and watch how firm the needles or leaves are.'],
                ],
                'notes' => [
                    'species' => [
                        'pinus-thunbergii' => 'Black pine handles long-wet soil and dried-out needles poorly.',
                        'ulmus-parvifolia' => 'Elm has thin leaves and quickly loses turgor in dry air.',
                        'ficus-retusa' => 'Ficus copes well with swings in moisture.',
                    ],
                    'substrate' => [
                        'akadama' => 'Pure akadama breaks down and compacts quickly, and dries out fast as well.',
                        'akadama-kiryu' => 'An akadama and kiryu mix gives balanced drainage.',
                        'universal' => 'All-purpose soil compacts and suffocates the roots: the biggest risk factor.',
                    ],
                    'watering' => [
                        'weekly' => 'Watering on a rigid once-a-week schedule risks drying out.',
                        'dry-top' => 'Watering once the top layer has dried is the best practice.',
                        'daily' => 'Daily watering risks overwatering and root rot.',
                    ],
                    'light' => [
                        'south' => 'A south-facing window heats the pot and speeds up evaporation.',
                        'east' => 'An east-facing windowsill gives gentle morning sun.',
                        'terrace' => 'A terrace increases evaporation through wind, but gives plenty of light.',
                    ],
                ],
            ],
        ],
        'causes' => [
            'eyebrow' => 'Causes',
            'title' => 'Why bonsai dry out indoors',
            'lead' => 'A tree rarely dies overnight. Usually one of four care mistakes is behind it, and each leaves different traces.',
            'symptom' => 'Symptom',
            'overwatering' => [
                'imageAlt' => 'Trunk base and roots of a maple in a shallow pot of soil',
                'kicker' => 'The mistake that is hardest to notice',
                'title' => 'Overwatering and root rot',
                'text' => 'Roots in a shallow pot need oxygen as much as water. Water standing in the drip tray suffocates the fine root hairs, which start to rot, and the leaves and needles turn brown despite the wet soil.',
                'symptom' => 'limp, brown leaves on moist soil',
            ],
            'drought' => [
                'title' => 'Dried-out root ball',
                'text' => 'Organic soil that dries rock-hard stops absorbing water. Water from the can runs down the sides of the pot and the core of the root ball stays dry.',
                'symptom' => 'brittle needles and leaves drying while still green',
            ],
            'pruning' => [
                'title' => 'Pruning at the wrong time',
                'text' => 'Hard pruning in early spring on species that bleed sap heavily (e.g. Japanese maple) weakens the tree and opens wounds to fungal infections.',
                'symptom' => 'dying shoot tips',
            ],
            'wire' => [
                'title' => 'Wire left on too long',
                'text' => 'Aluminium or copper wire left on a branch while it thickens grows into the bark and cuts through the tissue that carries water.',
                'symptom' => 'deep scars from the wire coils',
            ],
        ],
        'rescue' => [
            'eyebrow' => 'First aid',
            'title' => 'Is your tree wilting? Start with these three steps.',
            'lead' => 'Dropping buds and limp leaves mean the roots cannot keep up with the water supply. You can do the most within the first day.',
            'link' => 'Not sure what is happening? Describe the symptoms in the Clinic',
            'bath' => [
                'title' => 'Soak the root ball',
                'text' => 'Submerge the pot up to the rim in lukewarm (about 20°C), soft water for 20–30 minutes, until air bubbles stop rising from the soil.',
                'note' => 'Do not feed a tree under water stress.',
            ],
            'cover' => [
                'title' => 'Shield against evaporation',
                'text' => 'Cover a deciduous tree with a clear, perforated bag. It limits evaporation from the leaves and gives the roots time to recover.',
                'note' => '5 days at most, airing it for 10 minutes a day.',
            ],
            'shade' => [
                'title' => 'Shade and calm',
                'text' => 'Move the tree away from direct sun and drafts. Place it in bright, diffused light at a steady 18–21°C.',
                'note' => 'Do not turn the pot until the tree pushes new buds.',
            ],
        ],
        'styles' => [
            'eyebrow' => 'Styling forms',
            'title' => 'Three classic shapes',
            'aside' => 'Each style mirrors a tree from a different place: a forest, an open meadow or a rocky slope. In the Studio you try the shape on a model of your own tree before you cut anything.',
            'difficulty' => 'Difficulty:',
            'plan' => 'Plan {style} in the Studio',
            'moyogi' => [
                'imageAlt' => 'Bonsai in the Moyogi style, trunk with gentle curves',
                'title' => 'Informal upright',
                'text' => 'The trunk winds in gentle curves that shrink towards the top, and the apex returns right above the base. It mirrors a forest tree reaching for light. It forgives mistakes, which makes it a good first style.',
                'level' => 'medium',
            ],
            'chokkan' => [
                'imageAlt' => 'Bonsai in the Chokkan style, straight vertical trunk',
                'title' => 'Formal upright',
                'text' => 'A straight trunk tapers towards the apex, like a tree in an open meadow with no fight for light. It needs even nebari, roots spreading out in every direction.',
                'level' => 'high',
            ],
            'kengai' => [
                'imageAlt' => 'Bonsai in the Kengai style, a cascade falling below the pot',
                'title' => 'Cascade',
                'text' => 'The trunk falls below the bottom of the pot, like a tree pressed down by snow and sliding rocks on a mountain slope. It needs a tall pot and careful wiring.',
                'level' => 'very high',
            ],
        ],
        'faq' => [
            'eyebrow' => 'Questions',
            'title' => 'Before you add your first tree',
            'lead' => 'How KOMOREBI plans care, what the photo scanner does, where your data lives and how to start with your first bonsai.',
            'groups' => [
                [
                    'title' => 'How KOMOREBI works',
                    'text' => 'Schedule, reminders, photo scanner, sensor and your data.',
                    'items' => [
                        [
                            'question' => 'How does the schedule know when to water a tree?',
                            'answer' => 'From the soil moisture saved on the tree card. A healthy tree gets a task every 2 or 3 days: check the soil with a stick and water when the top centimetre has dried. A tree with low moisture gets a daily soak, at the top of the list. Conifers get misting on Mondays, Wednesdays and Saturdays, and the whole collection gets feeding every 14 days. You add your own care tasks yourself and tick each one off with a single click.',
                        ],
                        [
                            'question' => 'Will I get a watering reminder?',
                            'answer' => 'Yes, in the app. The bell in the header shows trees with low moisture, the number of tasks for today, wire checks and upcoming seasonal windows for each species. KOMOREBI does not send email reminders or push notifications.',
                        ],
                        [
                            'question' => 'How does the photo scanner in the Clinic work?',
                            'answer' => 'You upload a photo of the tree and can add what has happened to it lately (up to 500 characters). A vision model answers fixed questions about what the photo shows, and rules pick the cause: drought, overwatering, pests or nutrient deficiency. The result comes with a confidence level and steps that go into the schedule with one button. It is a hint, not a diagnosis.',
                        ],
                        [
                            'question' => 'Do I need a moisture sensor?',
                            'answer' => 'No, the schedule and the Clinic work without it. The sensor is an ESP32 board with a capacitive probe in the pot. It sends a reading at most every 30 seconds and, after calibration (dry soil 0%, wet 100%), replaces the moisture on the tree card. Below 25% the tree gets the status "Needs watering".',
                        ],
                        [
                            'question' => 'Does KOMOREBI work on a phone and offline?',
                            'answer' => 'On a phone, yes: you open the site in a browser and install nothing. The layout works from 320 px screen width, and on screens up to 1024 px the sections sit in the bottom bar. It does not work offline, because the data is stored in your account on the server, not on the phone.',
                        ],
                        [
                            'question' => 'Who can see my photos and notes?',
                            'answer' => 'Only you. Trees, the journal and scans are saved in your account, and photos sit in a directory outside the public part of the server: only the logged-in owner gets the file. For the Clinic assessment the photo goes to a vision model in Ollama, run by the app administrator: on the same server by default or, if they set it up that way, on another computer of theirs. We store the password only as an Argon2id hash.',
                        ],
                    ],
                ],
                [
                    'title' => 'Care',
                    'text' => 'Where to start and what to do when a tree weakens.',
                    'items' => [
                        [
                            'question' => 'How often should I water a bonsai?',
                            'answer' => 'Not by the calendar, but when the top centimetre of soil has dried. Push a bamboo stick into the soil and pull it out after a few minutes: dark and damp means it is too early to water. Water thoroughly until water flows out of the drainage holes, and do not leave it in the drip tray.',
                        ],
                        [
                            'question' => 'Which style should I start shaping a bonsai with?',
                            'answer' => 'With Moyogi, the informal upright style. The trunk winds in gentle curves, so a single pruning mistake is easy to hide. Chokkan, the straight trunk, needs even nebari (roots spreading out in every direction), and the Kengai cascade needs a tall pot and careful wiring. In the Studio you plan the pruning and wiring for the chosen style.',
                        ],
                        [
                            'question' => 'My bonsai is dropping leaves. What should I do first?',
                            'answer' => 'In autumn this is natural for deciduous species. At any other time, touch the soil. Wet soil with browning leaves points to overwatering: stop watering and empty the drip tray. Soil that is dry all the way down needs a 20 to 30 minute soak, described in the First aid section. If the symptoms match neither case, take a photo of the tree in the Clinic.',
                        ],
                    ],
                ],
            ],
        ],
        'cta' => [
            'register' => 'Create account',
            'guestTitle' => 'See the records, schedule and Clinic in action',
            'guestLead' => 'One form and an activation link by email. After your first login the collection has sample trees, so you can try the schedule and the Clinic right away.',
            'haveAccount' => 'I already have an account',
            'userTitle' => 'See what your trees need today',
            'userLead' => 'The schedule gathers watering, feeding and styling work for the whole collection.',
            'openSchedule' => 'Open schedule',
        ],
    ],

    'js' => [
        'network' => [
            'offline' => 'No connection to the server. Please try again.',
            'saveFailed' => 'Could not save.',
            'themeFailed' => 'Could not save the theme.',
        ],
        'password' => [
            'show' => 'Show password',
            'hide' => 'Hide password',
        ],
        'validation' => [
            'required' => 'Fill in this field.',
            'minlength' => [
                'one' => 'Enter at least {count} character.',
                'other' => 'Enter at least {count} characters.',
            ],
            'maxlength' => [
                'one' => 'Enter at most {count} character.',
                'other' => 'Enter at most {count} characters.',
            ],
            'pattern' => 'The value has an invalid format.',
            'email' => 'Enter a valid email address.',
            'number' => 'Enter a whole number.',
            'min' => 'Enter a number no smaller than {min}.',
            'max' => 'Enter a number no larger than {max}.',
            'match' => 'The values do not match.',
            'bad' => 'Enter a valid value.',
            'notSent' => 'The form was not sent.',
            'fix' => [
                'one' => 'Fix one field:',
                'other' => 'Fix {count} fields:',
            ],
            'counterUnit' => 'characters',
        ],
        'strength' => [
            'label' => 'Password strength: {level}',
            'levels' => [
                'none' => 'none',
                'weak' => 'Weak',
                'medium' => 'Medium',
                'strong' => 'Strong',
            ],
            'criteria' => [
                'length' => 'At least 8 characters',
                'cases' => 'Lowercase and uppercase letters',
                'digit' => 'A digit',
                'special' => 'A special character, e.g. ! ? # %',
            ],
            'met' => 'Met: ',
            'missing' => 'Missing: ',
        ],
        'registerCheck' => [
            'login' => [
                'free' => 'Login available',
                'checking' => 'Checking whether the login is available…',
                'taken' => 'This login is already taken. Choose another one.',
            ],
            'email' => [
                'free' => 'Address available',
                'checking' => 'Checking whether the address is available…',
                'taken' => 'This email address already has an account.',
            ],
        ],
    ],
];
