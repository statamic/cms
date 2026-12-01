<?php

namespace Tests\Extensions;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TranslatorTest extends TestCase
{
    #[Test]
    public function json_translations_with_numeric_keys_are_excluded_from_the_control_panel_translations()
    {
        $translator = app('translator');
        $translator->setLocale('de');

        $translations = $translator->toJson();

        $this->assertEquals('Zwei-Faktor-Authentifizierung', $translations['*.2FA']);
        $this->assertArrayNotHasKey('*.0', $translations);
        $this->assertArrayNotHasKey('*.404', $translations);
    }
}
