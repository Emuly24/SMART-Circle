<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

/**
 * What a partner teacher agrees to before recording their first guest lesson.
 * Changing the wording means a new VERSION; guest tutors then agree again before the next recording.
 */
final class GuestPresenterAgreement
{
    public const VERSION = '2026-12';

    /** @var list<string> */
    public const POINTS = [
        'I teach only the subjects I have been invited for, and I prepare the lesson on the topic I agreed to.',
        'My lesson answers “why does this matter, and where is it used in real life?”, in clear and encouraging words.',
        'The tutor watches my lesson first and decides when it is published. It carries my name as “Guest tutor”.',
        'The lesson stays free for SMART Circle students. I may ask the tutor to take it down.',
        'I do not ask students for money, gifts, favours or private contact, and I report any worry about a child’s safety to the tutor.',
        'I do not show students’ names, faces or private information in a lesson.',
        'My access to the board ends on the day shown in my invitation, and the tutor may end it earlier.',
    ];
}
