<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * The topics of the English section. Their words are in database/english/{topic} (built by tools/build-english.php).
 *
 *   name, intro   on the pages            one, many   what an entry is called
 *   group         what the groups are     learn       how the list is read ("Open a word ...")
 *   sample        one line for the card   gap         what the playground may ask (see public/assets/js/english/questions.js)
 */
final class EnglishTopics
{
    public const ALL = [
        'prepositions' => [
            'name' => 'Prepositions and prepositional verbs', 'short' => 'Prepositions', 'one' => 'word', 'many' => 'prepositions and verbs', 'group' => 'Part',
            'intro' => 'Small words such as at, in and because of, and the verbs that always take the same small word: depend on, listen to.',
            'sample' => 'We **waited for** the bus.', 'asks' => ['gap', 'meaning', 'trio', 'match'],
        ],
        'phrasal-verbs' => [
            'name' => 'Phrasal verbs', 'short' => 'Phrasal verbs', 'one' => 'phrasal verb', 'many' => 'phrasal verbs', 'group' => 'Letter',
            'intro' => 'A verb and a small word that together mean something new: give up, turn down, run out of.',
            'sample' => 'Never **give up**.', 'asks' => ['gap', 'meaning', 'term', 'trio', 'match'],
        ],
        'idioms' => [
            'name' => 'Idioms and figurative expressions', 'short' => 'Idioms', 'one' => 'idiom', 'many' => 'idioms', 'group' => 'Letter',
            'intro' => 'Groups of words with a meaning you cannot guess from each word, with proverbs and comparisons: a piece of cake, as busy as a bee.',
            'sample' => 'The test was **a piece of cake**.', 'asks' => ['gap', 'meaning', 'term', 'trio', 'match'],
        ],
        'collocations' => [
            'name' => 'Collocations', 'short' => 'Collocations', 'one' => 'collocation', 'many' => 'collocations', 'group' => 'Kind',
            'intro' => 'Words that belong together: make a mistake, do homework, heavy rain.',
            'sample' => '**Heavy rain** fell all night.', 'asks' => ['gap', 'meaning', 'trio', 'match'],
        ],
        'confusable-words' => [
            'name' => 'Confusable words', 'short' => 'Confusable words', 'one' => 'word', 'many' => 'confusable words', 'group' => 'Kind',
            'intro' => 'Words that people mix up: their and there, borrow and lend, advice and advise.',
            'sample' => 'May I **borrow** your ruler?', 'asks' => ['gap', 'meaning', 'match'],
        ],
        'tenses' => [
            'name' => 'Tenses', 'short' => 'Tenses', 'one' => 'sentence', 'many' => 'sentences', 'group' => 'Tense',
            'intro' => 'Say when something happens: the twelve tenses and "going to", each with its negative and its question.',
            'sample' => 'She **has washed** the clothes already.', 'asks' => ['gap', 'kind', 'trio', 'match'],
        ],
        'verb-forms' => [
            'name' => 'Verb forms', 'short' => 'Verb forms', 'one' => 'verb', 'many' => 'verbs', 'group' => 'Letter',
            'intro' => 'The five forms of almost six thousand verbs: go, goes, went, gone, going.',
            'sample' => 'go, went, **gone**', 'asks' => ['forms', 'meaning', 'match'],
        ],
        'question-tags' => [
            'name' => 'Question tags', 'short' => 'Question tags', 'one' => 'sentence', 'many' => 'sentences', 'group' => 'Kind',
            'intro' => 'The short question at the end of a sentence: It is hot, isn\'t it?',
            'sample' => 'You will come, **won\'t you**?', 'asks' => ['gap', 'trio', 'match'],
        ],
        'adjective-order' => [
            'name' => 'Order of adjectives', 'short' => 'Order of adjectives', 'one' => 'phrase', 'many' => 'phrases', 'group' => 'Number',
            'intro' => 'Which describing word comes first: a beautiful old wooden table.',
            'sample' => 'She wove **a small round basket**.', 'asks' => ['order'],
        ],
        'registers' => [
            'name' => 'Registers', 'short' => 'Registers', 'one' => 'word', 'many' => 'words', 'group' => 'Field',
            'intro' => 'The words that belong to a job or a field: court, hospital, farm, bank, football and forty-five more.',
            'sample' => 'The **defendant** pleaded not guilty.', 'asks' => ['gap', 'meaning', 'term', 'kind', 'trio', 'match'],
        ],
    ];

    public static function exists(string $topic): bool
    {
        return isset(self::ALL[$topic]);
    }
}
