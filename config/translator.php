<?php

/*
| The braille codes of the online translator pages, run by public/translator/louis-worker.js.
| t: liblouis table list (unicode.dis first, so cells come out as Unicode braille).
| swap: signs typed as another before translating. This Spanish table closes ! with a period's
|    cell; both ends of an exclamation are the same cell, which it gives for ¡.
| a: how braille is read back to text. "letters" and the rest build a reading map from the
|    table (this liblouis build cannot read those codes back itself, or reads them wrong);
|    "ueb" uses liblouis, with punctuation split off the words first.
*/
$marks = ".,;:?!()\"'-";

return [
    'tables' => [
            "en-g2" => ["t" => "unicode.dis,en-ueb-g2.ctb", "a" => ["ueb" => true]],
            "en-g1" => ["t" => "unicode.dis,en-ueb-g1.ctb", "a" => ["ueb" => true]],
            "es" => ["t" => "unicode.dis,es-g1.ctb", "swap" => ["!" => "¡"], "a" => ["cells" => ["235" => "!"], "letters" => "abcdefghijklmnopqrstuvwxyzáéíóúüñ", "marks" => $marks."¿¡", "opening" => ["?" => "¿", "!" => "¡"]]],
            "fr" => ["t" => "unicode.dis,fr-bfu-comp6.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzàâçéèêëîïôœùûü", "marks" => $marks."«»/%+=€&*@"]],
            "pt" => ["t" => "unicode.dis,pt-pt-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzáàâãçéêíóôõúü", "marks" => $marks]],
            "de" => ["t" => "unicode.dis,de-de-g1.ctb", "a" => ["cells" => ["346" => "ie", "16" => "au", "126" => "eu", "146" => "ei", "1456" => "ch", "156" => "sch", "34" => "äu", "23456" => "st"], "groups" => ["sch", "äu", "au", "eu", "ei", "ie", "ch", "st"], "letters" => "abcdefghijklmnopqrstuvwxyzäöüß", "marks" => $marks]],
            "it" => ["t" => "unicode.dis,it-it-comp6.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzàèéìíòóùú", "marks" => $marks]],
            "nl" => ["t" => "unicode.dis,nl-NL-g0.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzëïéèäöü", "marks" => $marks]],
            "pl" => ["t" => "unicode.dis,Pl-Pl-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyząćęłńóśźż", "marks" => $marks]],
            "lv" => ["t" => "unicode.dis,Lv-Lv-g1.utb", "a" => ["letters" => "abcdefghijklmnopqrstuvwxyzāčēģīķļņšūž", "marks" => $marks]],
            "el" => ["t" => "unicode.dis,el.ctb", "a" => ["letters" => "αβγδεζηθικλμνξοπρστυφχψωάέήίόύώϊϋΐΰς", "marks" => $marks]],
            "ru" => ["t" => "unicode.dis,ru-ru-g1.utb", "a" => ["letters" => "абвгдеёжзийклмнопрстуфхцчшщъыьэюя", "marks" => $marks]],
            "ar" => ["t" => "unicode.dis,ar-ar-g1.utb", "a" => ["letters" => "ابتثجحخدذرزسشصضطظعغفقكلمنهويءآأإؤئىة", "marks" => $marks]],
        ],
];
