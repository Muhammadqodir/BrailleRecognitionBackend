<?php

// The "braille to text" page. Values are HTML (our own text). Braille cells come from the site's own
// engine (public/translator/louis-worker.js) and read back to the text beside them.
return [
    'seo_title' => 'Brajl na tekst: tłumacz z alfabetu Braille’a online',
    'seo_description' => 'Zamień brajl na tekst online. Wklej brajl, wpisz go sześcioma punktami albo prześlij zdjęcie i przeczytaj po polsku. Także angielski, hiszpański, francuski, niemiecki i inne.',
    'h1' => 'Tłumacz z brajla na tekst',
    'lead' => 'Zamień brajl na zwykły polski tekst. Wklej go, wpisz sześcioma punktami albo prześlij zdjęcie.',
    'paper_t' => 'Brajl jest na papierze, tabliczce albo pudełku?',
    'paper_p' => 'Nie musisz go przepisywać. Prześlij zdjęcie i przeczytaj tekst.',
    'paper_a' => 'Prześlij zdjęcie',
    'sample' => '⠨⠏⠕⠞⠗⠁⠋⠊⠎⠵ ⠞⠕ ⠏⠗⠵⠑⠉⠵⠽⠞⠁⠩⠢', // Potrafisz to przeczytać?
    'ways_h2' => 'Trzy sposoby, aby zamienić brajl na tekst',
    'ways' => [
        ['Ze zdjęcia', 'Najlepsze do wszystkiego, co wydrukowano punktami: strony, etykiety, tabliczki na drzwiach. <a href=":photo">Prześlij zdjęcie</a>, a kod zostanie wykryty automatycznie.'],
        ['Przez wklejenie', 'Jeśli brajl jest już na ekranie (⠉⠵⠑⠪⠩), skopiuj go do pola powyżej. Tekst pojawi się od razu.'],
        ['Punkt po punkcie', 'Spójrz na każdy znak, dotknij tych samych punktów w tłumaczu i dodaj znak. Punkty 1, 2, 3 są po lewej od góry do dołu, a 4, 5, 6 po prawej.'],
    ],
    'ex_h2' => 'Brajl, na który możesz trafić',
    'ex_try' => 'Otwórz w tłumaczu',
    'examples' => [
        ['⠨⠝⠊⠑ ⠙⠕⠞⠽⠅⠁⠩', 'Nie dotykać', 'Tabliczka w muzeum'],
        ['⠨⠏⠕⠅⠬⠚ ⠼⠃⠚⠙', 'Pokój 204', 'Tabliczka na drzwiach. Znak przed 204 to znak liczby'],
        ['⠨⠺⠎⠵⠽⠎⠞⠅⠊⠑⠛⠕ ⠝⠁⠚⠇⠑⠏⠎⠵⠑⠛⠕⠖', 'Wszystkiego najlepszego!', 'Kartka z życzeniami'],
        ['⠨⠏⠁⠗⠁⠉⠑⠞⠁⠍⠕⠇ ⠼⠑⠚⠚ ⠍⠛', 'Paracetamol 500 mg', 'Opakowanie leku'],
    ],
    'signs_h2' => 'Polskie litery i znaki',
    'signs_p' => 'Każda polska litera ze znakiem diakrytycznym ma własny znak brajla. Wielkie litery i liczby poprzedza osobny znak.',
    'signs' => [
        ['ą', '⠡'],
        ['ć', '⠩'],
        ['ę', '⠱'],
        ['ł', '⠣'],
        ['ń', '⠹'],
        ['ó', '⠬'],
        ['ś', '⠪'],
        ['ź', '⠮'],
        ['ż', '⠯'],
        ['A', '⠨⠁'],
        ['1', '⠼⠁'],
        ['.', '⠄'],
        [',', '⠂'],
        ['?', '⠢'],
        ['!', '⠖'],
    ],
    'why_h2' => 'Gdy tekst wygląda źle',
    'why' => [
        ['Wybierz właściwy język', 'Ten sam znak może być inną literą w innym języku. Wybierz język, w którym napisano brajl, a nie swój.'],
        ['Sprawdź, gdzie jest góra', 'Do góry nogami większość znaków zamienia się w inne poprawne znaki i tekst traci sens. Na stronie wiersze zwykle zaczynają się od lewej.'],
        ['Poszukaj znaku liczby', 'Cyfry to te same znaki co litery od a do j. Dopiero znak ⠼ sprawia, że ⠼⠃⠚⠙ to 204, a nie „bjd”.'],
        ['Policz punkty jeszcze raz', 'Jeden pominięty punkt zmienia literę: ⠃ to b, ⠁ to a. Zużyty brajl lepiej widać w świetle padającym z boku.'],
    ],
    'faq_h2' => 'Pytania i odpowiedzi',
    'faq' => [
        ['Jak przetłumaczyć brajl na polski?', 'Jeśli jest na papierze, <a href=":photo">prześlij zdjęcie</a>. Jeśli masz go jako znaki, wklej je do tłumacza na tej stronie. Możesz też wpisać każdy znak sześcioma punktami.'],
        ['Co jest napisane brajlem na opakowaniach leków?', 'Zwykle nazwa leku, często z dawką. W Unii Europejskiej nazwa musi być na opakowaniu w brajlu.'],
        ['Czy brajl jest taki sam w każdym języku?', 'Nie. Litery od a do z są zwykle takie same, ale różnią się litery ze znakami diakrytycznymi, interpunkcja i skróty.'],
        ['Jaki brajl mogę wkleić?', 'Brajl Unicode, czyli znaki wyglądające jak punkty (⠁⠃⠉). Pliki BRF zapisują go zwykłymi znakami z klawiatury, których ta strona nie czyta.'],
        ['Czy mogę zamienić tekst na brajl?', 'Tak. Wybierz Tekst → Brajl albo otwórz <a href=":translator">tłumacz brajla</a>.'],
    ],
];
