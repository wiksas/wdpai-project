<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\ClinicKnowledge;
use App\Service\Translator;
use Tests\TestCase;

final class ClinicKnowledgeTest extends TestCase
{
    public function testEnglishQuestionAboutYellowLeavesFindsAdvice(): void
    {
        $result = (new ClinicKnowledge(new Translator('en')))->answer('Leaves turn yellow, what should I do?');

        $this->assertTrue($result['matched']);
    }

    public function testQuestionWithoutKeywordsIsNotMatched(): void
    {
        $result = (new ClinicKnowledge(new Translator('en')))->answer('Tell me a joke');

        $this->assertFalse($result['matched']);
        $this->assertTrue($result['topics'] !== []);
    }
}
