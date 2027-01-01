<?php

declare(strict_types=1);

namespace SmartCircle\Application\Story;

/**
 * The story in one chain, from applying to alumni who share the tour with the next student.
 * Every scene takes over a card that an earlier scene handed on ('in' => 'out'); a unit test checks the whole chain.
 *
 * 'en' and 'ny' are [what happens, what this means for you]. The Chichewa is a draft for a fluent speaker to check.
 * 'short' is the line for the film's opening and for the reel. 'talk' is what the people say: [who, en, ny, also in the reel].
 */
final class Scenes
{
    /** chapter => [title en, title ny, part of the chain] */
    public const CHAPTERS = [
        'stuck' => ['Tadala is stuck', 'Tadala wasowa chochita', 'A'],
        'apply' => ['Two students apply', 'Ophunzira awiri alembetsa', 'A'],
        'again' => ['Not admitted this time', 'Osalandiridwa pa nthawi ino', 'B'],
        'first' => ['Alice’s first lesson', 'Phunziro loyamba la Alice', 'C'],
        'help' => ['Tadala asks for help', 'Tadala apempha thandizo', 'C'],
        'write' => ['English, and learning offline', 'Chingerezi, ndi kuphunzira popanda intaneti', 'C'],
        'board' => ['The tutor’s board', 'Bolodi la mphunzitsi', 'D'],
        'partners' => ['The team and the partner teachers', 'Aphunzitsi othandiza', 'D'],
        'practical' => ['Tadala’s science practical', 'Tadala ndi sayansi ya m’manja', 'D'],
        'head' => ['The head teacher, and a safe place', 'Mphunzitsi wamkulu, ndi malo otetezeka', 'D'],
        'helped' => ['After Form 4: being helped', 'Pambuyo pa Form 4: kuthandizidwa', 'E1'],
        'helping' => ['After Form 4: helping the next', 'Pambuyo pa Form 4: kuthandiza ena', 'E2'],
    ];

    /** card key => [line 1, line 2, colour role, sign]: real things on the site, never a picture of an idea */
    public const CARDS = [
        'tour_link' => ['The tour', 'shared link', 'blue', 'link'],
        'stuck' => ['Stuck', 'on three topics', 'amber', 'ask'],
        'applications' => ['2 applications', 'just sent', 'blue', 'form'],
        'quiz' => ['Entry quiz', 'answered', 'green', 'tick'],
        'decision' => ['Decision', 'by the tutor', 'blue', 'form'],
        'letter' => ['Admission letter', 'and setup code', 'green', 'letter'],
        'confirmed' => ['Guardian', 'confirmed', 'green', 'tick'],
        'kind_letter' => ['A kind letter', 'what you keep', 'amber', 'letter'],
        'library' => ['Free library', 'open to all', 'green', 'book'],
        'account' => ['My account', 'is ready', 'green', 'tick'],
        'home' => ['My home page', 'for today', 'blue', 'home'],
        'topic_open' => ['Topic open', 'taught at school', 'green', 'tick'],
        'question' => ['A question', 'about 04:12', 'amber', 'ask'],
        'practice' => ['Practice', 'my answers', 'blue', 'pen'],
        'drawing' => ['My drawing', 'in my answer', 'blue', 'pen'],
        'feedback' => ['Partly there', 'next step', 'amber', 'tick'],
        'recheck' => ['Re-check', 'answered', 'green', 'tick'],
        'next_step' => ['Not yet', 'and one next step', 'amber', 'tick'],
        'my_request' => ['My request', 'taught at school', 'blue', 'ask'],
        'mole_lesson' => ['The lesson', 'I asked for', 'green', 'play'],
        'got_it' => ['Got it', 'after trying again', 'green', 'tick'],
        'proud' => ['Explained', 'to a classmate', 'green', 'star'],
        'booklet' => ['Booklet', 'saved on phone', 'green', 'book'],
        'words' => ['20 words', 'practised', 'pink', 'book'],
        'my_letter' => ['My letter', 'sent for marking', 'pink', 'letter'],
        'action' => ['Action needed', '1 tap away', 'amber', 'letter'],
        'notes' => ['New notes', 'published', 'green', 'book'],
        'lesson' => ['New lesson', 'recorded', 'blue', 'play'],
        'check_notes' => ['Notes to check', 'for the teacher', 'amber', 'ask'],
        'approved' => ['Approved by', 'Mrs. Sokoloku', 'green', 'tick'],
        'tick' => ['Topic taught', 'Form 1 and 4', 'green', 'tick'],
        'guest_lesson' => ['Guest lesson', 'checked first', 'amber', 'play'],
        'summary' => ['School summary', 'booklet', 'blue', 'book'],
        'needs' => ['What we need', 'from the school', 'amber', 'form'],
        'help' => ['Help request', 'from alumni', 'blue', 'ask'],
        'step' => ['Step done', 'and checked', 'green', 'tick'],
        'settled' => ['Settled in', 'can now advise', 'green', 'tick'],
        'guide' => ['How to apply', 'pinned guide', 'blue', 'pin'],
        'story' => ['My story', 'from Angella', 'green', 'star'],
    ];

    /** The first 15 seconds of the film. */
    public const OPENING = ['apply', 'decide', 'letter', 'board', 'balance', 'add'];
    /** The reel on /join, before the facts for parents and the end card. */
    public const REEL = ['stuck', 'friend', 'apply', 'letter', 'guardian', 'not_yet', 'lesson', 'drawing', 'marking', 'ask_help', 'explain', 'got_it', 'helped', 'guide', 'shine'];

    /**
     * @var array<string, array{chapter: string, place: string, people: list<array{0: string, 1: string, 2: string}>, panel: string, in: string, also?: string, out: string,
     *   en: array{0: string, 1: string}, ny: array{0: string, 1: string}, covers: list<string>, link?: array{0: string, 1: string}, short?: array{0: string, 1: string}, talk?: list<array{0: string, 1: string, 2: string, 3: bool}>}>
     */
    public const ALL = [
        'stuck' => ['chapter' => 'stuck', 'place' => 'home', 'people' => [['tadala', 'think', 'think']], 'panel' => 'worries', 'in' => 'tour_link', 'out' => 'stuck',
            'en' => ['Tadala, in Form 3, works hard every evening. But moles in chemistry, quadratic equations and English tenses will not stay in her head.', 'Being stuck does not mean you are not clever. It is where learning starts.'],
            'ny' => ['Tadala wa mu Form 3 amalimbikira madzulo aliwonse. Koma ma mole a mu Chemistry, ma quadratic equation ndi ma tense a Chingerezi sakumulowa.', 'Kusamvetsa sikutanthauza kuti ndinu wosazindikira. Ndi pamene kuphunzira kumayambira.'],
            'short' => ['Tadala works hard, but three topics will not stay in.', 'Tadala amalimbikira, koma mitu itatu sikumulowa.'],
            'talk' => [['tadala', 'I read it again and again. Why can’t I get this?', 'Ndawerenga mobwerezabwereza. Bwanji sindikumvetsa?', true]], 'covers' => ['struggle']],
        'friend' => ['chapter' => 'stuck', 'place' => 'village', 'people' => [['alice', 'phone', 'glad'], ['tadala', 'think', 'calm']], 'panel' => 'found', 'in' => 'stuck', 'also' => 'tour_link', 'out' => 'tour_link',
            'en' => ['On the way to school Alice sees that her friend is sad. Somebody has sent Alice a link: free lessons, and tutors who answer.', 'Telling one person that you are stuck is the first step.'],
            'ny' => ['Popita kusukulu Alice aona kuti mnzake wakhumudwa. Alice walandira linki: maphunziro aulere, ndi aphunzitsi oyankha mafunso.', 'Kuuza munthu mmodzi kuti simukumvetsa ndi sitepe yoyamba.'],
            'short' => ['Alice has found free lessons, and tutors who answer.', 'Alice wapeza maphunziro aulere, ndi aphunzitsi oyankha.'],
            'talk' => [['alice', 'You are not alone. Look, here we can ask for help!', 'Suli wekha. Taona, apa tingapemphe thandizo!', true], ['tadala', 'Really? Then let us try.', 'Zoonadi? Tiyeni tiyese.', false]], 'covers' => ['struggle', 'sharing']],
        'apply' => ['chapter' => 'apply', 'place' => 'home', 'people' => [['alice', 'phone', 'smile'], ['tadala', 'phone', 'think']], 'panel' => 'form', 'in' => 'tour_link', 'out' => 'applications',
            'en' => ['Alice, in Form 1, and Tadala, in Form 3, fill in the form on a shared phone. An email address is a choice, not a must.', 'Applying is free and takes about 15 minutes.'],
            'ny' => ['Alice wa mu Form 1 ndi Tadala wa mu Form 3 alemba fomu pa foni imodzi. Imelo si yokakamiza.', 'Kulembetsa ndi kwaulere ndipo kumatenga mphindi 15.'],
            'short' => ['Two students apply on one phone.', 'Ophunzira awiri alembetsa pa foni imodzi.'], 'covers' => ['application'], 'link' => ['/apply', 'Apply']],
        'quiz' => ['chapter' => 'apply', 'place' => 'home', 'people' => [['alice', 'think', 'think']], 'panel' => 'quiz', 'in' => 'applications', 'out' => 'quiz',
            'en' => ['Alice ticks what her class has covered. Her quiz asks only about Standard 8 and those first Form 1 topics, and no two quizzes are the same.', 'We look for where you are, not for who is best.'],
            'ny' => ['Alice asankha zimene kalasi yake yaphunzira. Mafunso ake achokera mu Sitandade 8 ndi mitu yoyamba ya Form 1 yokha.', 'Timafuna kudziwa pamene muli, osati wopambana ndi ndani.'],
            'covers' => ['entry_quiz', 'application']],
        'decide' => ['chapter' => 'apply', 'place' => 'office', 'people' => [['osman', 'phone', 'calm']], 'panel' => 'mail', 'in' => 'quiz', 'out' => 'decision',
            'en' => ['Osman’s phone says “Action needed”. One tap opens both applications. A person reads each one and decides.', 'Nobody is chosen by a machine, and nobody waits for weeks.'],
            'ny' => ['Foni ya Osman ikuti “Action needed”. Kudina kamodzi, mafomu onse awiri atseguka. Munthu ndi amene amawerenga ndi kusankha.', 'Palibe amene amasankhidwa ndi makina.'],
            'short' => ['The tutor’s phone rings at once.', 'Foni ya mphunzitsi ilira nthawi yomweyo.'], 'covers' => ['action_email', 'decision']],
        'letter' => ['chapter' => 'apply', 'place' => 'home', 'people' => [['alice', 'cheer', 'glad'], ['amayi', 'rest', 'smile']], 'panel' => 'letter', 'in' => 'decision', 'out' => 'letter',
            'en' => ['Alice is admitted. Her letter brings a setup code for her own account.', 'With the code you choose your own password. We never ask for it.'],
            'ny' => ['Alice walandiridwa. Kalata yake ili ndi khodi yotsegulira akaunti yake.', 'Ndi khodiyi mumasankha mawu anu achinsinsi. Ife sitidzakufunsani.'],
            'short' => ['Alice is admitted!', 'Alice walandiridwa!'], 'covers' => ['decision']],
        'guardian' => ['chapter' => 'apply', 'place' => 'home', 'people' => [['amayi', 'phone', 'smile'], ['abambo', 'rest', 'kind']], 'panel' => 'chat', 'in' => 'letter', 'out' => 'confirmed',
            'en' => ['Amayi gets a message in Chichewa and confirms with two taps. Alice is already learning.', 'You confirm when you can. Your child is never blocked.'],
            'ny' => ['Amayi alandira uthenga wa m’Chichewa ndipo atsimikiza ndi kudina kawiri. Alice wayamba kale kuphunzira.', 'Mutsimikize mukapeza nthawi. Mwana wanu saletsedwa kuphunzira.'],
            'short' => ['You confirm when you can. Your child is never blocked.', 'Mutsimikize mukapeza nthawi. Mwana wanu saletsedwa.'], 'covers' => ['guardian']],
        'not_yet' => ['chapter' => 'again', 'place' => 'home', 'people' => [['tadala', 'phone', 'think']], 'panel' => 'keep', 'in' => 'decision', 'out' => 'kind_letter',
            'en' => ['There was no seat for Tadala this time. Her letter says so kindly, and lists what stays open to her.', 'The library, the English pages and the playground are yours, admitted or not.'],
            'ny' => ['Pa nthawi ino panalibe malo a Tadala. Kalata yake yanena mwaulemu, ndi kutchula zimene angagwiritsebe ntchito.', 'Laibulale, masamba a Chingerezi ndi playground ndi zanu, ngakhale simunalandiridwe.'],
            'short' => ['Not admitted? The library stays yours. Apply again.', 'Simunalandiridwe? Laibulale ndi yanu. Lembetsaninso.'], 'covers' => ['decision'], 'link' => ['/library', 'Open the free library']],
        'keep' => ['chapter' => 'again', 'place' => 'bus', 'people' => [['tadala', 'book', 'smile']], 'panel' => 'shelf', 'in' => 'kind_letter', 'out' => 'library',
            'en' => ['So Tadala reads the free handouts, learns ten idioms a week and practises on the bus.', 'You can start today, without an account.'],
            'ny' => ['Choncho Tadala awerenga zolemba zaulere, aphunzira mawu a Chingerezi, ndi kuyeserera m’basi.', 'Mutha kuyamba lero, popanda akaunti.'], 'covers' => ['decision', 'playground'], 'link' => ['/playground', 'Try the playground']],
        'reapply' => ['chapter' => 'again', 'place' => 'home', 'people' => [['tadala', 'cheer', 'glad'], ['osman', 'wave', 'smile']], 'panel' => 'quiz4', 'in' => 'library', 'out' => 'letter',
            'en' => ['In the next intake Tadala applies for Form 4, science. A new quiz covers Form 3 and the first Form 4 topics. This time there is a seat.', '“Not this time” never means “never”.'],
            'ny' => ['Pa gulu lotsatira Tadala alembetsa Form 4, sayansi. Mafunso atsopano achokera mu Form 3 ndi mitu yoyamba ya Form 4. Pano malo alipo.', '“Osati pano” sizitanthauza “sizidzatheka”.'], 'covers' => ['entry_quiz', 'application', 'decision'], 'link' => ['/apply', 'See when applications open']],
        'setup' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'phone', 'smile'], ['tadala', 'phone', 'smile']], 'panel' => 'login', 'in' => 'letter', 'out' => 'account',
            'en' => ['Both type their code, choose a password and put SMART Circle on the home screen. After a break they return to the page where they stopped.', 'It works in the browser of any phone. Nothing to buy.'],
            'ny' => ['Onse alemba khodi, asankha mawu achinsinsi, ndi kuika SMART Circle pa foni. Akabweranso, amapitiriza pamene analekera.', 'Imagwira ntchito pa foni iliyonse. Palibe chogula.'], 'covers' => ['account', 'installable']],
        'home' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'wave', 'glad']], 'panel' => 'dash', 'in' => 'account', 'out' => 'home',
            'en' => ['“Mwadzuka bwanji, Alice?” Her home page greets her and puts first what she uses most. “Why is this here?” explains each card.', 'You see the next small step, not a long list.'],
            'ny' => ['“Mwadzuka bwanji, Alice?” Tsamba lake limupatsa moni ndi kuika patsogolo zimene amagwiritsa ntchito kwambiri.', 'Mumaona chinthu chimodzi choti muchite, osati mndandanda wautali.'], 'covers' => ['dashboard']],
        'honest' => ['chapter' => 'first', 'place' => 'class', 'people' => [['alice', 'point', 'smile'], ['tadala', 'think', 'calm']], 'panel' => 'topics', 'in' => 'home', 'out' => 'topic_open',
            'en' => ['Alice sees Form 1 only; Tadala sees her Form 4 science topics. A topic opens when their own school has taught it.', 'We support your teacher. We never run ahead of your class.'],
            'ny' => ['Alice amaona za Form 1 zokha; Tadala amaona sayansi ya Form 4. Mutu umatseguka sukulu yawo ikauphunzitsa.', 'Timathandiza aphunzitsi anu. Sitithamangira kutsogolo kwa kalasi yanu.'], 'covers' => ['honesty', 'own_form']],
        'lesson' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'think', 'think']], 'panel' => 'player', 'in' => 'topic_open', 'out' => 'question',
            'en' => ['Alice watches Maupo’s lesson on fractions. At 04:12 she pauses and asks about exactly that moment.', 'Replay any part as often as you like. Nobody is waiting.'],
            'ny' => ['Alice aonera phunziro la Maupo la ma fractions. Pa 04:12 aimitsa ndi kufunsa za pamenepo.', 'Bwerezani mbali iliyonse kangapo. Palibe amene akudikira.'],
            'short' => ['Pause anywhere, and ask about that moment.', 'Imitsani paliponse, ndipo funsani za pamenepo.'], 'covers' => ['lesson_player']],
        'play' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'write', 'smile'], ['tadala', 'write', 'calm']], 'panel' => 'play', 'in' => 'topic_open', 'out' => 'practice',
            'en' => ['They practise: subject, lesson, part. Match pairs, play Trio or sprint for the exam, with hints on the way.', 'What you got wrong stays on your phone. It is for you alone.'],
            'ny' => ['Ayeserera: phunziro, mutu, gawo. Pali masewera ndi malangizo m’njira.', 'Zimene mwalakwitsa zimakhala pa foni yanu. Ndi zanu nokha.'], 'covers' => ['playground'], 'link' => ['/playground', 'Open the playground']],
        'drawing' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'write', 'glad'], ['tadala', 'write', 'smile']], 'panel' => 'draw', 'in' => 'practice', 'out' => 'drawing',
            'en' => ['Alice draws a fraction bar with her finger, and Tadala a long division and a ray diagram. The lines snap clean, and “Insert” puts them into the answer.', 'No printer, no scanner. Your finger is enough.'],
            'ny' => ['Alice ajambula ndi chala. Mizere iwongoka yokha, ndipo “Insert” amaika chithunzi m’yankho.', 'Palibe chosindikizira. Chala chanu chikwanira.'],
            'short' => ['Draw with a finger. The lines snap clean.', 'Jambulani ndi chala. Mizere iwongoka yokha.'], 'covers' => ['drawing']],
        'marking' => ['chapter' => 'first', 'place' => 'class', 'people' => [['maupo', 'write', 'kind'], ['taina', 'rest', 'smile']], 'panel' => 'marked', 'in' => 'drawing', 'also' => 'question', 'out' => 'feedback',
            'en' => ['Maupo marks Alice’s mathematics and Taina marks Tadala’s chemistry: “Got it”, “Partly there” or “Not yet”, with what went well and the next step.', 'You will never see a red cross here.'],
            'ny' => ['Maupo akonza masamu a Alice, Taina akonza chemistry ya Tadala: “Got it”, “Partly there” kapena “Not yet”, ndi zoti muchite.', 'Simudzaona mtanda wofiira kuno.'],
            'short' => ['No red crosses. Always a next step.', 'Palibe mtanda wofiira. Pali malangizo nthawi zonse.'], 'covers' => ['marking']],
        'recheck' => ['chapter' => 'first', 'place' => 'home', 'people' => [['alice', 'phone', 'glad'], ['maupo', 'wave', 'smile']], 'panel' => 'recheck', 'in' => 'feedback', 'out' => 'recheck',
            'en' => ['Alice thinks one answer was right, and asks for a re-check within 7 days. Maupo looks again and explains the decision.', 'Asking “why?” is part of learning here.'],
            'ny' => ['Alice akuganiza kuti yankho lina linali lolondola, ndipo apempha kuti liwonedwenso pasanathe masiku 7. Maupo aliwonanso.', 'Kufunsa “chifukwa chiyani?” ndi mbali ya kuphunzira.'], 'covers' => ['marking']],
        'lost' => ['chapter' => 'help', 'place' => 'home', 'people' => [['tadala', 'write', 'think']], 'panel' => 'try_one', 'in' => 'feedback', 'out' => 'next_step',
            'en' => ['Tadala is in Form 4 now, and in electrolysis the moles are back. They are still hard, but she tries the exercise anyway. The answer comes back as “Not yet”, with one clear next step.', '“Not yet” is not the end. It tells you where to look.'],
            'ny' => ['Tadala tsopano ali mu Form 4, ndipo mu electrolysis ma mole abweranso. Akumuvutabe, koma ayesa funso. Yankho libwera ndi “Not yet”, ndi malangizo amodzi omveka.', '“Not yet” si mapeto. Ikukuuzani pamene mungayang’ane.'],
            'talk' => [['tadala', 'So I multiplied, but I should divide. Why?', 'Ndiye ndinachulukitsa, koma ndimayenera kugawa. Chifukwa chiyani?', false]], 'covers' => ['struggle', 'marking']],
        'ask_help' => ['chapter' => 'help', 'place' => 'home', 'people' => [['tadala', 'phone', 'calm'], ['osman', 'phone', 'kind']], 'panel' => 'ask', 'in' => 'next_step', 'out' => 'my_request',
            'en' => ['She does not give up, and she does not hide it. Her class has covered electrolysis, so she asks for that topic, and writes exactly where she gets lost. Osman’s phone rings.', 'Ask in your own words. No question is too small.'],
            'ny' => ['Sakutaya mtima, ndipo sakubisa. Kalasi yake yaphunzira mutuwu, choncho aupempha, ndi kulemba pamene akusokonekera. Foni ya Osman ilira.', 'Funsani m’mawu anu. Palibe funso laling’ono.'],
            'short' => ['Tadala gets her seat, and asks for help.', 'Tadala wapeza malo, ndipo apempha thandizo.'],
            'talk' => [['tadala', 'Please help me. I get lost when grams become moles.', 'Chonde ndithandizeni. Ndimasokonekera magalamu akamasanduka ma mole.', true], ['osman', 'Thank you for asking, Tadala. We will make that lesson.', 'Zikomo pofunsa, Tadala. Tipanga phunziro limenelo.', false]], 'covers' => ['struggle', 'honesty']],
        'explain' => ['chapter' => 'help', 'place' => 'lab', 'people' => [['taina', 'point', 'glad']], 'panel' => 'moles', 'in' => 'my_request', 'out' => 'mole_lesson',
            'en' => ['Taina records a lesson for exactly that step: what one mole is, why we divide, and where bakers, chemists and fertiliser makers use it.', 'Every lesson says where you meet it in real life.'],
            'ny' => ['Taina ajambula phunziro la pamenepo: mole ndi chiyani, chifukwa chiyani timagawa, ndi kumene ophika buledi ndi opanga feteleza amaigwiritsa ntchito.', 'Phunziro lililonse limanena kumene mungaligwiritse ntchito pa moyo.'],
            'short' => ['Taina records a lesson for that very step.', 'Taina ajambula phunziro la pamenepo.'],
            'talk' => [['taina', 'A mole is like a dozen: a number we count with. So divide the grams by the mass of one mole.', 'Mole ili ngati dazeni: nambala yowerengera. Choncho gawani magalamu ndi kulemera kwa mole imodzi.', true]], 'covers' => ['struggle', 'lesson_player']],
        'got_it' => ['chapter' => 'help', 'place' => 'home', 'people' => [['tadala', 'cheer', 'glad']], 'panel' => 'solved', 'in' => 'mole_lesson', 'out' => 'got_it',
            'en' => ['Tadala plays that part three times, tries again, and this time it says “Got it”. Then she opens quadratics in the free library, and tenses in the English pages, and learns them the same way.', 'Stop, go back, try again. Nobody is counting how often.'],
            'ny' => ['Tadala abwereza gawolo katatu, ayesanso, ndipo tsopano pabwera “Got it”. Kenako atsegula ma quadratic mu laibulale yaulere ndi ma tense mu masamba a Chingerezi, ndi kuphunzira chimodzimodzi.', 'Imitsani, bwererani, yesaninso. Palibe amene akuwerengera.'],
            'short' => ['She replays it, and tries again.', 'Abwereza, ndipo ayesanso.'],
            'talk' => [['tadala', 'Twelve divided by twenty-four is half a mole. I get it! I get it!', 'Twelve kugawa ndi twenty-four ndi theka la mole. Ndamvetsa! Ndamvetsa!', true]], 'covers' => ['struggle', 'marking']],
        'offline' => ['chapter' => 'write', 'place' => 'bus', 'people' => [['alice', 'book', 'smile']], 'panel' => 'offline', 'in' => 'recheck', 'out' => 'booklet',
            'en' => ['On the bus there is no network. Alice reads her booklet and answers. “Waiting to send: 1” leaves when the internet is back.', 'Download once, learn all week.'],
            'ny' => ['M’basi mulibe netiweki. Alice awerenga kabuku kake ndi kuyankha. Mayankho amatumizidwa netiweki ikabwera.', 'Tsitsani kamodzi, phunzirani sabata yonse.'], 'covers' => ['offline', 'booklet']],
        'english' => ['chapter' => 'write', 'place' => 'class', 'people' => [['tadala', 'book', 'smile'], ['kanthuzi', 'point', 'kind']], 'panel' => 'english', 'in' => 'booklet', 'out' => 'words',
            'en' => ['Idioms, tenses, question tags and thousands more entries, with a short guide for each topic. After every 20 that you read, you practise them.', 'These pages are open to everyone in Malawi and beyond.'],
            'ny' => ['Mawu ndi malamulo a Chingerezi zikwizikwi, ndi chitsogozo chachifupi pa mutu uliwonse. Mukawerenga 20, mumayeserera.', 'Masamba amenewa ndi a aliyense.'], 'covers' => ['english'], 'link' => ['/english', 'Open the English pages']],
        'writing' => ['chapter' => 'write', 'place' => 'home', 'people' => [['alice', 'write', 'calm'], ['tadala', 'write', 'think']], 'panel' => 'studio', 'in' => 'words', 'out' => 'my_letter',
            'en' => ['In the writing studio Alice writes a letter to a friend and Tadala a short story, part by part, each with an example.', 'A blank page is no longer scary.'],
            'ny' => ['Alice alembera mnzake kalata, Tadala alemba nkhani yaifupi, gawo ndi gawo, ndi zitsanzo.', 'Pepala lopanda kanthu silioopsanso.'], 'covers' => ['writing'], 'link' => ['/english/writing', 'See how a letter is built']],
        'tutor_home' => ['chapter' => 'board', 'place' => 'office', 'people' => [['osman', 'phone', 'smile']], 'panel' => 'queue', 'in' => 'my_letter', 'also' => 'confirmed', 'out' => 'action',
            'en' => ['Osman’s home page puts first what cannot wait: a re-check, a guardian’s reply. One tap, done, and the card is gone.', 'Your question does not get lost in a long list.'],
            'ny' => ['Tsamba la Osman limaika patsogolo zimene sizingadikire. Kudina kamodzi, zatheka.', 'Funso lanu silisochera.'], 'covers' => ['dashboard', 'action_email']],
        'publish' => ['chapter' => 'board', 'place' => 'office', 'people' => [['osman', 'write', 'calm']], 'panel' => 'checklist', 'in' => 'action', 'out' => 'notes',
            'en' => ['Osman writes notes. A short checklist asks for a title, what it is about and what you will be able to do. Then it becomes a small book.', 'Free to download, and clear when printed in black and white.'],
            'ny' => ['Osman alemba zolemba. Mndandanda waufupi umaonetsetsa kuti zonse zilipo. Kenako zimakhala kabuku.', 'Kutsitsa ndi kwaulere, ndipo kamawerengeka bwino kakasindikizidwa.'], 'covers' => ['booklet'], 'link' => ['/library', 'Find a booklet']],
        'board' => ['chapter' => 'board', 'place' => 'office', 'people' => [['osman', 'write', 'smile']], 'panel' => 'board', 'in' => 'notes', 'out' => 'lesson',
            'en' => ['On the board, handwriting becomes smooth, and a rough triangle becomes a true one with its angle. Fractions, powers, Greek letters and science diagrams are one tap away.', 'Clear pictures, even on a small screen.'],
            'ny' => ['Pa bolodi, zolemba zimasalala, ndipo katatu kokhota kamawongoka ndi ngodya yake.', 'Zithunzi zooneka bwino, ngakhale pa foni yaing’ono.'],
            'short' => ['A rough sketch becomes a true triangle.', 'Chojambula chokhota chimawongoka.'], 'covers' => ['board']],
        'balance' => ['chapter' => 'board', 'place' => 'lab', 'people' => [['taina', 'point', 'smile']], 'panel' => 'balance', 'in' => 'notes', 'out' => 'lesson',
            'en' => ['Taina changes one number, and the board counts the atoms again. When both sides agree, it says so.', 'You see why an equation balances, not only that it does.'],
            'ny' => ['Taina asintha nambala imodzi, ndipo bolodi liwerenganso ma atomu. Mbali zonse zikafanana, limanena.', 'Mumaona chifukwa chake zimafanana.'],
            'short' => ['The board counts the atoms.', 'Bolodi limawerenga ma atomu.'], 'covers' => ['chemistry', 'board']],
        'add' => ['chapter' => 'board', 'place' => 'office', 'people' => [['osman', 'point', 'calm']], 'panel' => 'add', 'in' => 'notes', 'out' => 'lesson',
            'en' => ['In the middle of a recording, Osman pauses, slides in his notes and goes on in the same part. In the replay nobody hears a gap. Notes become slides, the pointer follows his voice, and erasing is part of the lesson.', 'Lessons without waiting, and small enough for weak internet.'],
            'ny' => ['Ali mkati mojambula, Osman aima pang’ono, aika zolemba zake, ndi kupitiriza. Poonera, simumva kudukiza.', 'Maphunziro osadikiritsa, ndiponso aang’ono kwa intaneti yofooka.'],
            'short' => ['Notes slide in. The lesson never stops.', 'Zolemba zilowa. Phunziro siliima.'], 'covers' => ['add_content', 'presenting']],
        'team' => ['chapter' => 'partners', 'place' => 'class', 'people' => [['maupo', 'write', 'smile'], ['taina', 'wave', 'smile']], 'panel' => 'team', 'in' => 'lesson', 'out' => 'check_notes',
            'en' => ['Maupo and Taina are volunteers. They sign the team agreement first, and each works only in their own subjects.', 'The person who marks your work knows the subject.'],
            'ny' => ['Maupo ndi Taina ndi odzipereka. Amayamba ndi kusaina mgwirizano, ndipo aliyense amagwira ntchito pa maphunziro ake okha.', 'Wokonza ntchito yanu amadziwa phunzirolo.'], 'covers' => ['team'], 'link' => ['/team', 'Meet our team']],
        'review' => ['chapter' => 'partners', 'place' => 'class', 'people' => [['sokoloku', 'write', 'kind'], ['kanthuzi', 'book', 'calm']], 'panel' => 'review', 'in' => 'check_notes', 'out' => 'approved',
            'en' => ['Teachers from real schools read the notes, comment, suggest missing syllabus topics, and sign: “Approved by Mrs. Sokoloku”.', 'You can see who checked what you read.'],
            'ny' => ['Aphunzitsi a m’masukulu amawerenga zolemba, amapereka ndemanga ndi kusaina: “Approved by Mrs. Sokoloku”.', 'Mumaona amene anaonanso zimene mukuwerenga.'], 'covers' => ['partner_review', 'partner_syllabus']],
        'ticks' => ['chapter' => 'partners', 'place' => 'class', 'people' => [['kanthuzi', 'point', 'smile'], ['alice', 'cheer', 'glad']], 'panel' => 'ticks', 'in' => 'approved', 'out' => 'tick',
            'en' => ['Mr. Kanthuzi ticks a topic for his Form 1 class and Mrs. Sokoloku one for her Form 4. For those students the lock opens. Teachers see progress and change no marks.', 'Your school and SMART Circle walk together.'],
            'ny' => ['Aphunzitsi amachonga mutu umene kalasi yawo yaphunzira. Kwa ophunzira amenewo, mutuwo umatseguka.', 'Sukulu yanu ndi SMART Circle zimayendera limodzi.'], 'covers' => ['partner_ticks', 'honesty']],
        'guest' => ['chapter' => 'practical', 'place' => 'lab', 'people' => [['sokoloku', 'point', 'smile'], ['osman', 'wave', 'smile']], 'panel' => 'guest', 'in' => 'tick', 'out' => 'guest_lesson',
            'en' => ['Tadala’s class asked for the food tests practical. Osman invites Mrs. Sokoloku, who presents it as a guest. He watches it before it goes out.', 'Many good teachers, one careful check.'],
            'ny' => ['Kalasi ya Tadala inapempha phunziro loyesa zakudya. Osman aitana Mrs. Sokoloku ngati mlendo. Osman amayamba waliona.', 'Aphunzitsi abwino ambiri, kuunika kumodzi.'], 'covers' => ['guest']],
        'practical' => ['chapter' => 'practical', 'place' => 'lab', 'people' => [['tadala', 'write', 'glad']], 'panel' => 'practical', 'in' => 'guest_lesson', 'out' => 'summary',
            'en' => ['Tadala follows the practical step by step, writes down what she sees and why iodine turns blue-black.', 'You meet the practical before the exam does.'],
            'ny' => ['Tadala atsatira phunziro la m’manja pang’onopang’ono, ndi kulemba zimene aona ndi chifukwa chake.', 'Mumadziwa za practical mayeso asanafike.'], 'covers' => ['lesson_player', 'guest']],
        'head' => ['chapter' => 'head', 'place' => 'office', 'people' => [['mphatso', 'book', 'smile']], 'panel' => 'school', 'in' => 'summary', 'out' => 'needs',
            'en' => ['Mphatso, the head teacher, sees Form 1 to Form 4 side by side, prints the school summary and shares what SMART Circle needs from the school.', 'The school is always informed. It can read, not change.'],
            'ny' => ['Mphatso, mphunzitsi wamkulu, amaona Form 1 mpaka Form 4, amasindikiza lipoti la sukulu, ndi kugawana zimene zikufunika.', 'Sukulu imadziwa nthawi zonse. Imawerenga, siisintha.'], 'covers' => ['head_teacher']],
        'safe' => ['chapter' => 'head', 'place' => 'office', 'people' => [['osman', 'phone', 'kind'], ['amayi', 'rest', 'smile']], 'panel' => 'safe', 'in' => 'needs', 'out' => 'help',
            'en' => ['An unkind message is removed, with the reason. An account can be closed, and a record of who did it stays. No strangers can write to your child.', 'A calm, safe place. Parents can ask anything, any time.'],
            'ny' => ['Uthenga wopanda ulemu umachotsedwa, ndi chifukwa chake. Mlendo sangalembere mwana wanu.', 'Malo abata ndi otetezeka. Makolo akhoza kufunsa nthawi iliyonse.'], 'covers' => ['moderation', 'trust'], 'link' => ['/safeguarding', 'How we keep everyone safe']],
        'helped' => ['chapter' => 'helped', 'place' => 'office', 'people' => [['esau', 'phone', 'think'], ['tasneem', 'write', 'calm'], ['osman', 'point', 'kind']], 'panel' => 'steps', 'in' => 'help', 'out' => 'step',
            'en' => ['Esau, Tasneem and Angella have finished Form 4. First they are helped themselves: application forms, NCHE and the loans board, one step at a time, each step checked.', 'SMART Circle helps its own first.'],
            'ny' => ['Esau, Tasneem ndi Angella amaliza Form 4. Choyamba iwowo amathandizidwa: mafomu, NCHE ndi loans board, pang’onopang’ono.', 'SMART Circle imayamba ndi kuthandiza ake.'],
            'short' => ['After Form 4, we help with college forms.', 'Pambuyo pa Form 4, timathandiza ndi mafomu a koleji.'], 'covers' => ['alumni_helped'], 'link' => ['/alumni-bridge', 'The Alumni Bridge']],
        'settled' => ['chapter' => 'helped', 'place' => 'campus', 'people' => [['angella', 'cheer', 'glad'], ['esau', 'wave', 'smile'], ['tasneem', 'book', 'smile']], 'panel' => 'stages', 'in' => 'step', 'out' => 'settled',
            'en' => ['Preparing, submitted, waiting, admitted, settled in. Until someone is settled in they may ask, but not yet advise.', 'Advice comes from people who have walked the road.'],
            'ny' => ['Kukonzekera, kutumiza, kudikira, kulandiridwa, kukhazikika. Asanakhazikike, amafunsa, koma salangiza ena.', 'Malangizo amachokera kwa amene adutsa njirayo.'], 'covers' => ['alumni_helped']],
        'guide' => ['chapter' => 'helping', 'place' => 'campus', 'people' => [['tadala', 'phone', 'smile'], ['esau', 'point', 'kind'], ['tasneem', 'wave', 'smile']], 'panel' => 'guide', 'in' => 'settled', 'out' => 'guide',
            'en' => ['Tadala asks how to apply to a college and to the loans board. Esau and Tasneem answer with the official links. Osman checks the guide and pins it for every student.', 'Ask someone who did it last year.'],
            'ny' => ['Tadala afunsa mmene angalembetsere ku koleji ndi loans board. Esau ndi Tasneem ayankha. Osman aunika chitsogozocho ndi kuchikhomera aliyense.', 'Funsani amene anachita chaka chatha.'],
            'short' => ['Then they guide the next students.', 'Kenako amatsogolera ophunzira ena.'], 'covers' => ['alumni_help']],
        'story' => ['chapter' => 'helping', 'place' => 'campus', 'people' => [['angella', 'wave', 'glad'], ['alice', 'book', 'smile'], ['tadala', 'rest', 'smile']], 'panel' => 'story', 'in' => 'guide', 'out' => 'story',
            'en' => ['Angella tells where she started, what helped, and where she is now. Alice and Tadala read it when they like.', 'One true story helps more than ten speeches.'],
            'ny' => ['Angella afotokoza pamene anayambira, chimene chinamuthandiza, ndi pamene ali lero.', 'Nkhani imodzi yoona imathandiza kuposa malankhulidwe khumi.'], 'covers' => ['alumni_stories'], 'link' => ['/alumni-bridge', 'Read the stories']],
        'shine' => ['chapter' => 'helping', 'place' => 'class', 'people' => [['tadala', 'point', 'glad'], ['alice', 'cheer', 'glad'], ['sokoloku', 'rest', 'kind']], 'panel' => 'proud', 'in' => 'got_it', 'out' => 'proud',
            'en' => ['In class the teacher asks who can explain moles. Tadala’s hand is the first one up. She shows it on the board, and the whole class claps.', 'The one who was stuck can become the one who explains.'],
            'ny' => ['M’kalasi aphunzitsi afunsa amene angafotokoze ma mole. Tadala ndi woyamba kukweza dzanja. Afotokoza pa bolodi, ndipo kalasi yonse iwomba m’manja.', 'Amene anasokonekera akhoza kukhala wofotokozera ena.'],
            'short' => ['Now Tadala explains it to her class.', 'Tsopano Tadala afotokozera kalasi yake.'],
            'talk' => [['tadala', 'I was stuck too. I asked for help. You can do it!', 'Inenso ndinasowa chochita. Ndinapempha thandizo. Inunso mungathe!', true]], 'covers' => ['struggle']],
        'share' => ['chapter' => 'helping', 'place' => 'village', 'people' => [['angella', 'phone', 'smile'], ['esau', 'wave', 'smile'], ['tasneem', 'wave', 'glad']], 'panel' => 'share', 'in' => 'story', 'also' => 'proud', 'out' => 'tour_link',
            'en' => ['They send this tour to friends and younger cousins. Somewhere a student opens it on a shared phone, and the circle begins again.', 'Who could you send it to?'],
            'ny' => ['Atumiza ulendowu kwa anzawo ndi abale awo. Kwinakwake wophunzira atsegula pa foni yobwereka, ndipo zimayambiranso.', 'Inuyo mungatumizire ndani?'], 'covers' => ['sharing'], 'link' => ['/apply', 'Start here']],
    ];

    /** Facts for parents on /join, word for word. @var list<array{0: string, 1: string}> */
    public const FACTS = [
        ['Free, always', 'Zaulere, nthawi zonse'],
        ['Safe: no strangers can message your child', 'Otetezeka: alendo sangalembere mwana wanu'],
        ['Works with weak internet, and offline', 'Imagwira ntchito ndi intaneti yofooka, komanso popanda intaneti'],
        ['No live classes to miss: replay any time', 'Palibe kalasi yophonya: bwerezani nthawi iliyonse'],
        ['We do not punish or report attendance', 'Sitilanga kapena kulembera obwera ndi ojomba'],
        ['No advertising', 'Palibe zotsatsa malonda'],
    ];

    /** @return list<string> keys of Coverage::MUST_SHOW that no scene shows */
    public static function missing(): array
    {
        return array_values(array_diff(array_keys(Coverage::MUST_SHOW), ...array_values(array_column(self::ALL, 'covers'))));
    }

    /** @return array<string, array<string, array<string, mixed>>> chapter => scene key => scene */
    public static function byChapter(): array
    {
        $out = array_fill_keys(array_keys(self::CHAPTERS), []);
        foreach (self::ALL as $key => $scene) {
            $out[$scene['chapter']][$key] = $scene;
        }

        return $out;
    }
}
