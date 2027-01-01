<?php

declare(strict_types=1);

namespace SmartCircle\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SmartCircle\Application\Assessments\QuestionBatch;
use SmartCircle\Application\Assessments\QuestionForm;

final class QuestionBatchTest extends TestCase
{
    public function testTheKindFollowsFromWhatIsTyped(): void
    {
        $q = QuestionBatch::parse("Q: Find the speed. [2]\nA: 80 km/h\n\nQ: Which gas?\na) oxygen\nb) carbon\ndioxide\nA: b\nQ: She ___ here since May. (1 mark)\nA: has been / has lived\n\nQ: Why do canoes float?\nThink of density.\nA: They are less dense\nthan water.\nQ3) Pick one\n A. x\n* B. y\nA: B");
        self::assertSame(['numeric', 'mcq', 'grammar_fill', 'short_text', 'mcq'], array_column($q, 'type'));
        self::assertSame(['Find the speed.', 2, '80', 'km/h'], [$q[0]['prompt'], $q[0]['marks'], $q[0]['answer'], $q[0]['unit']]);
        self::assertSame([['oxygen', 'carbon dioxide'], 1], [$q[1]['options'], $q[1]['correct']]);
        self::assertSame("has been\nhas lived", $q[2]['accepted']);
        self::assertSame(["Why do canoes float?\nThink of density.", "They are less dense\nthan water."], [$q[3]['prompt'], $q[3]['model_answer']]);
        self::assertSame(1, $q[4]['correct']);
        foreach ($q as $x) {
            self::assertSame([], QuestionForm::validate(['form' => 1, 'subject' => 'physics'] + $x)['errors']);
        }
    }

    public function testPartsOfOneQuestionAreNotChoices(): void
    {
        $q = QuestionBatch::parse("1. Define:\na) mass\nb) weight [4]\nA: Mass is the amount of matter; weight is a force.\n2. Next\nA: 3.2 x 10^4 J");
        self::assertCount(2, $q);
        self::assertSame(['short_text', "Define:\na) mass\nb) weight", 4], [$q[0]['type'], $q[0]['prompt'], $q[0]['marks']]);
        self::assertSame(['numeric', '3.2e4', 'J'], [$q[1]['type'], $q[1]['answer'], $q[1]['unit']]);
    }

    public function testNumbersInWordsAreNotNumbers(): void
    {
        foreach (['3 because it is prime' => 'short_text', '12' => 'numeric', '-4.5' => 'numeric', '25%' => 'numeric', '1,200 kg/m^3' => 'numeric', '1914 to 1918' => 'short_text', '30 °C' => 'numeric'] as $a => $type) {
            self::assertSame($type, QuestionBatch::parse("Q: What is it?\nA: $a")[0]['type'], (string) $a);
        }
        self::assertSame([], QuestionBatch::parse("  \n"));
    }
}
