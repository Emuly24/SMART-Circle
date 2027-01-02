<?php
/**
 * The formatting guide. Every "How it looks" is made by NoteMarkup itself, so the guide is always right.
 * Needs public/assets/js/notes-insert.js for the Copy buttons.
 */
use SmartCircle\Presentation\View\NoteMarkup;

$guide = [
    'Headings and words' => [
        ['Headings (they make the list “In these notes”)', "# Density\n## Measuring density\n### A small heading"],
        ['Bold and italic', "**Mass** is not the same as *weight*."],
        ['A new paragraph: leave an empty line', "First paragraph.\n\nSecond paragraph."],
    ],
    'Lists and numbering' => [
        ['Bullets, with bullets inside', "- Metals\n  - iron\n  - copper\n- Non-metals"],
        ['Numbers, then letters, then i) ii)', "1. Define:\na) mass\nb) weight\ni) on Earth\nii) on the Moon\n2. Explain why they differ."],
        ['Numbering goes on after a paragraph', "1. Weigh the stone.\n\nWrite the mass down.\n\n2. Measure its volume."],
        ['Start at any number', "7. The seventh step\n8. The eighth step"],
        ['Start again at 1: put a heading or --- in between', "1. Last step\n\n---\n\n1. First step of the next task"],
    ],
    'Boxes: they go on until an empty line' => [
        ['Real life (amber). Also “Why it matters:”, “Where it is used:”, “Did you know?”', "> Real life: a canoe floats on the lake\nbecause it is less dense than water.\n- wood floats\n- a stone sinks"],
        ['Remember (blue). Also “Key idea:”', "> Remember: density is mass ÷ volume."],
        ['Example (green). Also “Tip:”. A line with only > is an empty line inside the box', "> Example: a stone has mass 50 g.\n= ρ = frac{m}{V} = frac{50}{20}\n>\n> So the answer is 2.5 g/cm^3."],
        ['Careful (red)', "> Careful: never taste chemicals."],
        ['Imagine (violet). Also “Think of:”. A picture in the mind before the rule', "> Imagine: you carry an empty bucket, then the same bucket full of water.\nThe size did not change. What did?"],
        ['A new word, said simply', "> New word: **density** is how much mass is packed into each cubic centimetre."],
        ['Stop and think (also “Try it:”). What follows “Answer:” stays closed until the student asks for it', "> Stop and think: does a big thing always sink?\nAnswer: No. A big log floats and a small stone sinks."],
    ],
    'Mathematics and science' => [
        ['Calculation steps, one on each line', "= v = u + at\n= v = 0 + 9.8 * 2\n= v = 19.6 m/s"],
        ['Fractions, powers and small numbers below', "frac{3}{4}, x^2, 10^{-3}, H_2O, CO_{2}"],
        ['Arrows and signs', "Zn + 2HCl -> ZnCl_2 + H_2\nN_2 + 3H_2 <=> 2NH_3\nx >= 2, y != 5, +-3, sqrt16, \\Delta H, \\pi, \\therefore"],
    ],
    'Tables' => [
        ['Your own table: the first row is the heading', "| Metal | With water |\n| Sodium | Reacts fast |\n| Copper | No reaction |"],
        ['A standard table (choose from “Standard table…”)', '[table: gasTests]'],
    ],
    'Links' => [
        ['A website', '[The Moon, NASA](https://science.nasa.gov/moon/)'],
        ['Other notes or a lesson (use “🔗 Link” to choose one)', '[Notes about the mole](note:1)'],
        ['A standard table, shown at the end of the notes', '[the gas tests](table:gasTests)'],
    ],
];
?>
<div class="format-guide">
    <?php foreach ($guide as $group => $rows): ?>
        <h3 class="h4"><?= e($group) ?></h3>
        <?php foreach ($rows as [$what, $code]): ?>
            <div class="format-guide__row">
                <p class="format-guide__what"><?= e($what) ?></p>
                <div class="format-guide__code"><pre><code><?= e($code) ?></code></pre><button type="button" class="btn btn--small btn--ghost js-copy-example" hidden>Copy</button></div>
                <div class="format-guide__look note-prose"><?= NoteMarkup::render($code) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <p class="muted">Colours and fonts always come from the brand: you never choose them, so all notes look the same.</p>
</div>
