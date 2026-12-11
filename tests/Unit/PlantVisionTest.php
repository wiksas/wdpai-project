<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\PlantVision;
use App\Service\Translator;
use Tests\TestCase;

final class PlantVisionTest extends TestCase
{
    public function testNoPlantOnPhotoGivesNoAssessment(): void
    {
        foreach ([[], ['plant' => false, 'crisp' => true]] as $answers) {
            $result = PlantVision::diagnose($answers);

            $this->assertFalse($result['plantVisible']);
            $this->assertSame('unclear', $result['cause']);
            $this->assertSame(0, $result['vitality']);
            $this->assertSame('low', $result['confidence']);
            $this->assertSame([], $result['observations']);
        }
    }

    public function testHealthyPlantWithoutSymptoms(): void
    {
        $result = PlantVision::diagnose(['plant' => true, 'yellow' => false, 'insects' => false]);

        $this->assertTrue($result['plantVisible']);
        $this->assertSame('healthy', $result['cause']);
        $this->assertSame('good', $result['condition']);
        $this->assertSame(92, $result['vitality']);
        $this->assertSame('medium', $result['confidence']);
        $this->assertSame('', $result['verify']);
    }

    public function testDrySymptomsPointToUnderwatering(): void
    {
        // crisp (3) + soilDry (3) + brown (1) = 7 punktów, waga uszkodzeń 2 + 1 + 3 = 6.
        $result = PlantVision::diagnose(['plant' => true, 'crisp' => true, 'soilDry' => true, 'brown' => true]);

        $this->assertSame('underwatering', $result['cause']);
        $this->assertSame('high', $result['confidence']);
        $this->assertSame('critical', $result['condition']);
        $this->assertSame(88 - 6 * 7, $result['vitality']);
        $this->assertSame(3, count($result['observations']));
    }

    public function testWetSymptomsPointToOverwateringWithExtraActions(): void
    {
        $plain = PlantVision::diagnose(['plant' => true, 'mushy' => true, 'trunkRot' => true]);
        $wet = PlantVision::diagnose(['plant' => true, 'mushy' => true, 'trunkRot' => true, 'soilWet' => true]);

        $this->assertSame('overwatering', $plain['cause']);
        $this->assertSame('overwatering', $wet['cause']);
        $this->assertSame('warning', $plain['condition'], 'waga 3 + 2 = 5');
        $this->assertSame(5, count($plain['actions']), 'lista zaleceń jest przycięta do 5');
        $this->assertNotSame($plain['actions'], $wet['actions'], 'mokre podłoże dodaje zalecenie');
    }

    public function testContradictorySymptomsAreUnclear(): void
    {
        $result = PlantVision::diagnose(['plant' => true, 'crisp' => true, 'soilWet' => true]);

        $this->assertSame('unclear', $result['cause']);
        $this->assertSame('low', $result['confidence']);
        $this->assertNotSame('', $result['verify']);
    }

    public function testOwnerNoteResolvesAmbiguousPhoto(): void
    {
        $answers = ['plant' => true, 'limp' => true];

        $withoutNote = PlantVision::diagnose($answers);
        $withNote = PlantVision::diagnose($answers, 'Doniczka stoi w wodzie od tygodnia');

        $this->assertSame('unclear', $withoutNote['cause']);
        $this->assertSame('overwatering', $withNote['cause']);
        $this->assertSame('high', $withNote['confidence'], 'zdjęcie i opis wskazują to samo');
        $this->assertSame(1, count($withNote['noteHints']));
    }

    public function testEnglishNoteResolvesPhotoAndRespectsNegation(): void
    {
        $answers = ['plant' => true, 'limp' => true];
        $english = new Translator('en');

        $overwatered = PlantVision::diagnose($answers, 'I think I overwatered it, the pot is always wet', $english);
        $negated = PlantVision::diagnose($answers, "I didn't overwater it, I water once a week", $english);
        $forgot = PlantVision::diagnose(['plant' => true, 'crisp' => true], 'I forgot to water it during the holidays', $english);

        $this->assertSame('overwatering', $overwatered['cause']);
        $this->assertSame('Possible overwatering', PlantVision::causeLabel($overwatered['cause'], $english));
        $this->assertSame(['From your notes: the tree may have been watered too often'], $overwatered['noteHints']);
        $this->assertSame('unclear', $negated['cause']);
        $this->assertSame([], $negated['noteHints']);
        $this->assertSame('underwatering', $forgot['cause']);
        $this->assertSame('high', $forgot['confidence'], 'zdjęcie i opis wskazują to samo');
    }

    public function testNegatedNoteIsIgnored(): void
    {
        $result = PlantVision::diagnose(['plant' => true, 'limp' => true], 'Na pewno nie przelewam, podlewam raz w tygodniu');

        $this->assertSame('unclear', $result['cause']);
        $this->assertSame([], $result['noteHints']);
    }

    public function testBlurryPhotoLowersConfidence(): void
    {
        $result = PlantVision::diagnose(['plant' => true, 'blurry' => true]);

        $this->assertSame('healthy', $result['cause']);
        $this->assertSame('low', $result['confidence']);
    }

    public function testNormalizeAcceptsAndClampsValidAnalysis(): void
    {
        $result = PlantVision::normalize([
            'plantVisible' => 1,
            'condition' => 'warning',
            'cause' => 'overwatering',
            'confidence' => 'very-high',
            'vitality' => 150,
            'summary' => "  Linia\npierwsza\t\x07 druga  ",
            'observations' => ['Liście żółkną', 'ok', ['zagnieżdżone'], 'Podłoże mokre', 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'],
            'actions' => 'nie lista',
        ]);

        $this->assertTrue($result['plantVisible']);
        $this->assertSame(100, $result['vitality']);
        $this->assertSame('low', $result['confidence'], 'nieznana pewność');
        $this->assertSame('Linia pierwsza druga', $result['summary']);
        $this->assertSame(['Liście żółkną', 'Podłoże mokre'], $result['observations']);
        $this->assertSame([], $result['actions']);
        $this->assertSame('', $result['verify']);
        $this->assertSame(0, PlantVision::normalize(['plantVisible' => true, 'condition' => 'good', 'cause' => 'healthy', 'vitality' => -5])['vitality']);
    }

    public function testNormalizeRejectsIncompleteOrUnknownValues(): void
    {
        $this->assertNull(PlantVision::normalize([]));
        $this->assertNull(PlantVision::normalize(['plantVisible' => true, 'condition' => 'good']), 'brak przyczyny');
        $this->assertNull(PlantVision::normalize(['plantVisible' => true, 'condition' => 'good', 'cause' => 'aliens']));
        $this->assertNull(PlantVision::normalize(['plantVisible' => true, 'condition' => 'dead', 'cause' => 'healthy']));
    }

    public function testCleanNoteFlattensAndLimitsText(): void
    {
        $this->assertSame('Podlewam co dzień rano', PlantVision::cleanNote("  Podlewam\r\nco dzień\t rano "));
        $this->assertSame('5', PlantVision::cleanNote(5));
        $this->assertSame(PlantVision::MAX_NOTE, mb_strlen(PlantVision::cleanNote(str_repeat('ż', 600))));
    }

    public function testCleanNoteRejectsNonText(): void
    {
        $this->assertSame('', PlantVision::cleanNote(['tablica']));
        $this->assertSame('', PlantVision::cleanNote(null));
        $this->assertSame('', PlantVision::cleanNote(" \n\t "));
    }
}
