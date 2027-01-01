<?php

declare(strict_types=1);

/*
 * Feature flags: every feature that needs a stronger host than InfinityFree, or a decision by the tutor.
 *
 * A flag is listed here only once the feature is built. Each one works in both positions: off means the
 * fallback runs, never that something breaks. To change one on the server, add to secrets.php:
 *
 *     'features' => ['turnstile' => true],
 *
 * docs/upgrades.md explains what each flag needs and what to change with it (a unit test checks the two agree).
 */

return [
    'flags' => [
        'ink_webgl' => [
            'default'  => true,
            'what'     => 'The lesson board draws ink with the graphics chip of the device, so that full pages scroll and zoom smoothly.',
            'needs'    => 'Nothing on the server: a phone, tablet or computer with WebGL2. Slow or old devices are noticed and use the fallback.',
            'fallback' => 'The same ink on a plain canvas.',
        ],
        'student_canvas' => [
            'default'  => true,
            'what'     => 'Students draw answers, working and questions on a canvas with the tools of the lesson board, and the tutor writes on them.',
            'needs'    => 'Nothing beyond InfinityFree: one small request for each drawing (at most about 1 MB) and disk space for the pictures.',
            'fallback' => 'A photo of their work on paper; the tutor answers in words.',
        ],
        'student_canvas_vector' => [
            'default'  => true,
            'what'     => 'The strokes of a drawing are kept with its picture, so that every line can be changed later.',
            'needs'    => 'Nothing on the server except a little more space in the database (up to about 500 KB for a very full drawing).',
            'fallback' => 'Only the picture is kept: opening a drawing again means drawing on top of it.',
        ],
        'english_corpus_edge' => [
            'default'  => false,
            'what'     => 'A content delivery network keeps the files of the English word lists for the playground close to the students.',
            'needs'    => 'A domain behind a CDN that obeys Cache-Control, such as the free plan of Cloudflare (needs a domain of your own).',
            'fallback' => 'The site sends the files itself. Each is about 20 KB, and a device that has one only asks whether it changed.',
        ],
        'booklet_metadata' => [
            'default'  => true,
            'what'     => 'The tutor gives a booklet its objectives, dedication and authors, with a checklist before publishing.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Booklets use the headings and the name of the person who made the notes; nothing is asked before publishing.',
        ],
        'booklet_qr' => [
            'default'  => true,
            'what'     => 'Booklets carry a QR code that opens the website.',
            'needs'    => 'Nothing: the site makes the code itself.',
            'fallback' => 'The address in words.',
        ],
        'pdf_booklets' => [
            'default'  => true,
            'what'     => 'Notes can be downloaded as a PDF booklet, made by PHP without any other program.',
            'needs'    => 'Nothing beyond InfinityFree: the PHP parts dom, zlib and gd, about a second for a new booklet, and 50 to 500 KB of disk space each.',
            'fallback' => 'The same booklet as a page to print, or to save as a PDF with the browser.',
        ],
        'pdf_booklets_edge' => [
            'default'  => false,
            'what'     => 'A content delivery network keeps the PDF booklets of the free library close to the readers.',
            'needs'    => 'A domain behind a CDN that obeys Cache-Control, such as the free plan of Cloudflare (needs a domain of your own).',
            'fallback' => 'The site sends the files itself. A device that has one only asks whether it changed.',
        ],
        'partner_topic_ticks' => [
            'default'  => true,
            'what'     => 'Partner teachers add their own classes and tick what each has covered; the topic then opens for that class only.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Teachers tick for the whole school.',
        ],
        'partner_syllabus' => [
            'default'  => true,
            'what'     => 'Partner teachers see the whole topic list of their subjects, suggest changes (title, code, term, description, order, reference) or archiving, and ask for lessons; the tutor accepts each one.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Teachers suggest a missing topic on the Contribute page only.',
        ],
        'partner_note_review' => [
            'default'  => true,
            'what'     => 'Comments in threads between partner teachers and tutors on notes that are being checked, with @mentions.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Teachers approve or ask for changes with one comment, as before.',
        ],
        'partner_guest_presenter' => [
            'default'  => true,
            'what'     => 'The tutor invites a partner teacher to present one lesson until a chosen day; the teacher agrees to the guest presenter agreement before the first recording.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The tutor switches guest teaching on and off by hand on the teacher\'s page.',
        ],
        'head_teacher_view' => [
            'default'  => true,
            'what'     => 'Head teachers sign in and see their whole school as numbers, what SMART Circle needs from the staff, and a summary to print or save as PDF. They change nothing.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The tutor opens the same summary on the school\'s page and prints it or sends the PDF.',
        ],
        'alumni_bridge' => [
            'default'  => true,
            'what'     => 'Alumni are helped step by step with their own applications first. Once settled in, they answer students\' questions, write guides that are checked, and tell their stories. Public page /alumni-bridge.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The alumni page, the community board and the tutor\'s list of alumni, as before.',
        ],
        'tutor_action_email' => [
            'default'  => true,
            'what'     => 'The tutor gets an email about work that cannot wait: urgent things at once, the rest together after 10 minutes, each thing once.',
            'needs'    => 'Zoho SMTP, which the site already uses.',
            'fallback' => 'The bell and the dashboard show the same work.',
        ],
        'tutor_action_email_edge' => [
            'default'  => false,
            'what'     => 'A timer outside the site (a free Cloudflare Worker) starts the check every few minutes, so emails go out even when nobody visits.',
            'needs'    => 'A host that lets a Worker call the site (InfinityFree\'s visitor check does not), a free Cloudflare account, and security.timer_key in secrets.php.',
            'fallback' => 'The check runs after ordinary page visits.',
        ],
        'action_queue_admin' => [
            'default'  => true,
            'what'     => 'The card “Waiting for you” on the tutor\'s dashboard and the page /studio/actions: mark done, pause a kind for 24 hours, choose what is urgent, see the emails.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The tutor finds waiting work on each page, as before.',
        ],
        'greeting_pool' => [
            'default'  => true,
            'what'     => 'Dashboards greet people for the time of day, in English, Chichewa or both, without repeating the last five; students also see a word from the tutor, the lesson they left half-way and a re-check on its way.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The dashboard shows a plain “Hello” and one fixed line.',
        ],
        'dashboard_adaptive' => [
            'default'  => true,
            'what'     => 'Dashboard cards remember on the device what a person uses: recently used ones come first, and cards can be pinned, moved or hidden. Nothing is sent to the site.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'All cards stay in their usual order.',
        ],
        'explore_popup' => [
            'default'  => true,
            'what'     => 'A small Explore button opens a window with links that fit the page. It stays away from logging in, forms, tests, private talks and recording.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The links at the foot of every page.',
        ],
        'offline_app' => [
            'default'  => true,
            'what'     => 'The site works as an app: scripts and fonts are read from the device, pages opened lately open without internet for as long as a login lasts (public pages: a month), a strip shows what waits to be sent, and the site can be put on the home screen.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Only lessons and notes saved with “Save for offline” open without internet.',
        ],
        'api_v1' => [
            'default'  => true,
            'what'     => 'The interface for apps (/api/v1): signing in with tokens, sync, and everything a member may see or do, by the same rules as the site.',
            'needs'    => 'Works on InfinityFree for the site itself. Phone apps need a host without InfinityFree’s browser check, which answers programs with a page of its own.',
            'fallback' => 'The website does everything without it.',
        ],
        'realtime_stream' => [
            'default'  => false,
            'what'     => 'New notifications reach an open app, and the bell on an open page, at once (server-sent events, 25 seconds at a time).',
            'needs'    => 'A host that allows long answers and many PHP processes at the same time.',
            'fallback' => 'Apps ask when they are opened and with each sync; the bell counts when a page opens.',
        ],
        'character_system' => [
            'default'  => true,
            'what'     => 'Alice, Tadala, Osman and the others, drawn by PHP from one list (Application/Story/Cast), appear in the tour, the short film and on empty pages.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The same pages with only the screens and the cards.',
        ],
        'character_empty_states' => [
            'default'  => true,
            'what'     => 'A person from the story keeps an empty page or an error page company, never scolding.',
            'needs'    => 'Nothing beyond InfinityFree; needs character_system.',
            'fallback' => 'The words alone.',
        ],
        'tour_page' => [
            'default'  => true,
            'what'     => 'The tour at /tour: the whole story from applying to the alumni, in English and Chichewa, and a map of one page to print.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => '“How it works” opens the About page.',
        ],
        'tour_cartoon' => [
            'default'  => true,
            'what'     => 'The tour moves while you scroll, and plays as a film.',
            'needs'    => 'Nothing beyond InfinityFree. People who chose less movement see still pictures.',
            'fallback' => 'The same pictures, still.',
        ],
        'join_page' => [
            'default'  => true,
            'what'     => 'The page for new students and parents at /join: a film of five minutes about two students who are stuck, why we exist, how to join and what stays open to everyone, and the facts for parents.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The application page and the About page.',
        ],
        'join_cartoon' => [
            'default'  => true,
            'what'     => 'The film on /join plays.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Its scenes stand below each other, still.',
        ],
        'cartoon_video_files' => [
            'default'  => true,
            'what'     => 'The animated films with voices, made from the story: they play on /tour and /join and can be shared on WhatsApp, when they are in public/media.',
            'needs'    => 'Nothing beyond InfinityFree: each file stays under 10 MB, so the tour comes in parts.',
            'fallback' => 'The pages play the same story themselves, with words instead of voices.',
        ],
        'cartoon_video_export' => [
            'default'  => false,
            'what'     => 'tools/build_videos.sh may write new video files of the tour and the short film.',
            'needs'    => 'A computer with PHP, Chromium (Playwright) and FFmpeg. It never runs on the website.',
            'fallback' => 'The files made earlier, and the films on the pages.',
        ],
        'youth_cast' => [
            'default'  => true,
            'what'     => '“Try as” practice accounts carry the names of the story (Alice, Tadala, Maupo …), with sample work to look at.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Practice accounts with plain names such as “Practice Student (Form 1)”.',
        ],
        'practice_generators' => [
            'default'  => true,
            'what'     => '“Try one like it”: new questions of the same kind, with new numbers, hints and steps, made on the student’s device.',
            'needs'    => 'Nothing: it works without internet too.',
            'fallback' => 'Students practise the questions the tutors wrote.',
        ],
        'turnstile' => [
            'default'  => false,
            'what'     => 'Cloudflare Turnstile check on public forms, on top of the built-in spam protection.',
            'needs'    => 'A free Cloudflare account, a site key and secret key in secrets.php, and a host that allows outgoing HTTPS.',
            'fallback' => 'Honeypot, time trap and per-address limits kept in the database.',
        ],
        'shape_library' => [
            'default'  => true,
            'what'     => 'More than 200 ready-made drawings for every subject (cells, circuits, apparatus, tools) in the menu of the lesson board.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'Pen, lines, boxes and circles, the objects for maths and science, and pictures from the device.',
        ],
        'full_text_search' => [
            'default'  => false,
            'what'     => 'The search of notes while recording uses a full-text index, so it stays quick with thousands of notes. The first search makes the index.',
            'needs'    => 'A database that allows a full-text index on a big table; worth it from about a thousand notes.',
            'fallback' => 'The database reads through the notes for each search, which is quick enough for some hundreds of notes.',
        ],
        'analytics_pipeline' => [
            'default'  => true,
            'what'     => 'Site visits are added up once a day and kept as sums, so the report shows month by month also after the single visits are deleted. Nothing leaves the site.',
            'needs'    => 'Nothing beyond InfinityFree.',
            'fallback' => 'The report reaches back 180 days, as long as the single visits are kept.',
        ],
        'edge_cache' => [
            'default'  => false,
            'what'     => 'A content delivery network gives public pages to visitors who are not signed in, so that a busy day costs the site few hits.',
            'needs'    => 'A domain of your own behind a CDN that obeys Cache-Control, set to skip its cache for everyone with a cookie of the site.',
            'fallback' => 'The site makes each page; a browser that has it only asks whether it changed.',
        ],
        'background_jobs' => [
            'default'  => false,
            'what'     => 'The server’s own timer sends emails and messages and does the daily and weekly work, also when nobody visits.',
            'needs'    => 'A host with cron (one line that runs bin/jobs.php every minute).',
            'fallback' => 'The same work runs after ordinary page visits, also when the timer stops for 10 minutes.',
        ],
        'realtime_push' => [
            'default'  => false,
            'what'     => 'Messages on a phone or computer while the site is closed, for those who switch them on in their profile. Only the title is sent, encrypted for that device.',
            'needs'    => 'A host that lets PHP call other sites, keys from bin/push-keys.php in secrets.php, and offline_app.',
            'fallback' => 'The bell on the site, and email.',
        ],
    ],
];
