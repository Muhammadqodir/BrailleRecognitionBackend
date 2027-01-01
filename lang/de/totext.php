<?php

// The "braille to text" page. Values are HTML (our own text). Braille cells come from the site's own
// engine (public/translator/louis-worker.js) and read back to the text beside them.
return [
    'seo_title' => 'Blindenschrift in Text übersetzen: Braille online lesen',
    'seo_description' => 'Blindenschrift online in Text übersetzen. Braille einfügen, mit den sechs Punkten eingeben oder ein Foto hochladen und auf Deutsch lesen. Auch Englisch, Französisch und mehr.',
    'h1' => 'Blindenschrift in Text übersetzen',
    'lead' => 'Mach aus Brailleschrift lesbares Deutsch. Füge sie ein, gib sie mit den sechs Punkten ein oder lade ein Foto hoch.',
    'paper_t' => 'Steht die Blindenschrift auf Papier, einem Schild oder einer Packung?',
    'paper_p' => 'Du musst sie nicht eintippen. Lade ein Foto hoch und lies den Text.',
    'paper_a' => 'Foto hochladen',
    'sample' => '⠅⠁⠝⠝⠾ ⠙⠥ ⠙⠁⠎ ⠇⠑⠎⠑⠝⠢', // kannst du das lesen?
    'ways_h2' => 'Drei Wege von Braille zu Text',
    'ways' => [
        ['Mit einem Foto', 'Am besten für alles, was in Punkten gedruckt ist: eine Seite, ein Etikett, ein Türschild. <a href=":photo">Lade ein Bild hoch</a>, der Braille-Code wird automatisch erkannt.'],
        ['Durch Einfügen', 'Steht das Braille schon auf dem Bildschirm (⠓⠁⠇⠇⠕), kopiere es in das Feld oben. Der Text erscheint sofort.'],
        ['Punkt für Punkt', 'Sieh dir jedes Zeichen an, tippe im Übersetzer dieselben Punkte an und füge das Zeichen hinzu. Die Punkte 1, 2, 3 liegen links von oben nach unten, 4, 5, 6 rechts.'],
    ],
    'ex_h2' => 'Blindenschrift, die dir begegnen kann',
    'ex_try' => 'Im Übersetzer öffnen',
    'examples' => [
        ['⠝⠊⠹⠞ ⠃⠑⠗⠳⠓⠗⠑⠝', 'nicht berühren', 'Ein Schild im Museum'],
        ['⠵⠊⠍⠍⠑⠗ ⠼⠃⠚⠙', 'zimmer 204', 'Ein Türschild. Das Zeichen vor 204 ist das Zahlzeichen'],
        ['⠁⠇⠇⠑⠎ ⠛⠥⠞⠑ ⠵⠥⠍ ⠛⠑⠃⠥⠗⠞⠎⠞⠁⠛⠖', 'alles gute zum geburtstag!', 'Eine Karte'],
        ['⠏⠁⠗⠁⠉⠑⠞⠁⠍⠕⠇ ⠼⠑⠚⠚ ⠍⠛', 'paracetamol 500 mg', 'Eine Medikamentenpackung'],
    ],
    'signs_h2' => 'Zeichen für Umlaute und Lautgruppen',
    'signs_p' => 'In der deutschen Vollschrift haben Umlaute, ß und häufige Lautgruppen ein eigenes Zeichen. Großbuchstaben werden meist nicht gekennzeichnet, deshalb erscheint der Text hier klein geschrieben.',
    'signs' => [
        ['ä', '⠜'],
        ['ö', '⠪'],
        ['ü', '⠳'],
        ['ß', '⠮'],
        ['au', '⠡'],
        ['eu', '⠣'],
        ['ei', '⠩'],
        ['ie', '⠬'],
        ['äu', '⠌'],
        ['ch', '⠹'],
        ['sch', '⠱'],
        ['st', '⠾'],
        ['1', '⠼⠁'],
        ['.', '⠄'],
        [',', '⠂'],
        ['?', '⠢'],
        ['!', '⠖'],
    ],
    'why_h2' => 'Wenn der Text falsch aussieht',
    'why' => [
        ['Ist es Kurzschrift?', 'Viele deutsche Bücher sind in Kurzschrift gedruckt, in der ein Wort oft nur ein oder zwei Zeichen hat. Diese Seite liest die Vollschrift.'],
        ['Wähle die richtige Sprache', 'Dasselbe Zeichen kann in einer anderen Sprache ein anderer Buchstabe sein. Wähle die Sprache, in der das Braille geschrieben wurde.'],
        ['Prüfe, wo oben ist', 'Auf dem Kopf werden die meisten Zeichen zu anderen gültigen Zeichen, und der Text ergibt keinen Sinn. Auf einer Seite beginnen die Zeilen meist links.'],
        ['Zähle die Punkte noch einmal', 'Ein übersehener Punkt ändert den Buchstaben: ⠃ ist b, ⠁ ist a. Abgenutztes Braille siehst du besser mit Licht von der Seite.'],
    ],
    'faq_h2' => 'Fragen und Antworten',
    'faq' => [
        ['Wie übersetze ich Blindenschrift ins Deutsche?', 'Liegt sie auf Papier vor, <a href=":photo">lade ein Foto hoch</a>. Hast du sie als Zeichen, füge sie in den Übersetzer auf dieser Seite ein. Du kannst auch jedes Zeichen mit den sechs Punkten eingeben.'],
        ['Was steht in Blindenschrift auf Medikamentenpackungen?', 'Meist der Name des Medikaments, oft mit der Stärke. In der EU muss der Name in Blindenschrift auf der Packung stehen.'],
        ['Ist Blindenschrift in jeder Sprache gleich?', 'Nein. Die Buchstaben a bis z sind meist gleich, aber Umlaute und Akzente, Satzzeichen und Kürzungen unterscheiden sich.'],
        ['Welches Braille kann ich einfügen?', 'Unicode-Braille, also die Zeichen, die wie Punkte aussehen (⠁⠃⠉). BRF-Dateien speichern Braille mit normalen Tastaturzeichen, die hier nicht gelesen werden.'],
        ['Kann ich Text in Blindenschrift umwandeln?', 'Ja. Tippe auf Text → Braille oder öffne den <a href=":translator">Braille-Übersetzer</a>.'],
    ],
];
