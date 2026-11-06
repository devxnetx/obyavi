<?php

namespace Tests\Unit;

use App\Support\BulgarianAlternate;
use PHPUnit\Framework\TestCase;

class BulgarianAlternateTest extends TestCase
{
    public function test_cyrillic_labels_match_latin_and_keyboard_spelling(): void
    {
        $this->assertTrue(BulgarianAlternate::matches('Автомобили', 'avtomobili'));
        $this->assertTrue(BulgarianAlternate::matches('Автомобили', 'авто'));
        $this->assertTrue(BulgarianAlternate::matches('Автомобили', 'awtomobili'));
        $this->assertTrue(BulgarianAlternate::matches('Телефони', 'telefon'));
        $this->assertTrue(BulgarianAlternate::matches('Дизел', 'dizel'));
        $this->assertTrue(BulgarianAlternate::matches('BMW', 'бмв'));
        $this->assertTrue(BulgarianAlternate::matches('BMW', 'bmw'));
        $this->assertFalse(BulgarianAlternate::matches('BMW', 'audi'));
        $this->assertTrue(BulgarianAlternate::matches('Автомобили', 'а'));
        $this->assertFalse(BulgarianAlternate::matches('Автомобили', 'я'));
    }
}
