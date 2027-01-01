<?php

// The "braille to text" page. Values are HTML (our own text). Braille cells come from the site's own
// engine (public/translator/louis-worker.js) and read back to the text beside them.
return [
    'seo_title' => 'Da braille a testo: traduttore braille in italiano',
    'seo_description' => 'Traduci il braille in testo online. Incolla il braille, scrivilo con i sei punti o carica una foto e leggilo in italiano. Anche inglese, spagnolo, francese, tedesco e altri.',
    'h1' => 'Traduttore da braille a testo',
    'lead' => 'Trasforma il braille in italiano leggibile. Incollalo, scrivilo con i sei punti o carica una foto.',
    'paper_t' => 'Il braille è su carta, su un cartello o su una scatola?',
    'paper_p' => 'Non serve scriverlo. Carica una foto e leggi il testo.',
    'paper_a' => 'Carica una foto',
    'sample' => '⠨⠗⠊⠑⠎⠉⠊ ⠁ ⠇⠑⠛⠛⠑⠗⠑ ⠟⠥⠑⠎⠞⠕⠢', // Riesci a leggere questo?
    'ways_h2' => 'Tre modi per passare dal braille al testo',
    'ways' => [
        ['Con una foto', 'Il modo migliore per tutto ciò che è stampato in punti: una pagina, un’etichetta, la targa di una porta. <a href=":photo">Carica un’immagine</a> e il codice viene riconosciuto per te.'],
        ['Incollandolo', 'Se il braille è già sullo schermo (⠉⠊⠁⠕), copialo nel riquadro qui sopra. Il testo appare subito.'],
        ['Punto per punto', 'Guarda ogni cella e tocca gli stessi punti nel traduttore, poi aggiungi la cella. I punti 1, 2, 3 scendono a sinistra, 4, 5, 6 a destra.'],
    ],
    'ex_h2' => 'Il braille che puoi incontrare',
    'ex_try' => 'Apri nel traduttore',
    'examples' => [
        ['⠨⠝⠕⠝ ⠞⠕⠉⠉⠁⠗⠑', 'Non toccare', 'Un cartello in un museo'],
        ['⠨⠎⠁⠇⠁ ⠼⠃⠚⠙', 'Sala 204', 'La targa di una porta. La cella prima di 204 è il segnanumero'],
        ['⠨⠃⠥⠕⠝ ⠉⠕⠍⠏⠇⠑⠁⠝⠝⠕⠖', 'Buon compleanno!', 'Un biglietto'],
        ['⠨⠏⠁⠗⠁⠉⠑⠞⠁⠍⠕⠇⠕ ⠼⠑⠚⠚ ⠍⠛', 'Paracetamolo 500 mg', 'Una scatola di medicinale'],
    ],
    'signs_h2' => 'Lettere accentate e segni italiani',
    'signs_p' => 'Ogni lettera accentata ha la sua cella, quindi è ed é sono diverse. Le maiuscole e i numeri sono preceduti da un segno.',
    'signs' => [
        ['à', '⠷'],
        ['è', '⠮'],
        ['é', '⠿'],
        ['ì', '⠌'],
        ['ò', '⠬'],
        ['ù', '⠾'],
        ['A', '⠨⠁'],
        ['1', '⠼⠁'],
        ['.', '⠲'],
        [',', '⠂'],
        ['?', '⠢'],
        ['!', '⠖'],
    ],
    'why_h2' => 'Se il testo sembra sbagliato',
    'why' => [
        ['Scegli la lingua giusta', 'La stessa cella può essere un’altra lettera in un’altra lingua. Scegli la lingua in cui è scritto il braille, non la tua.'],
        ['Controlla il verso', 'Capovolte, quasi tutte le celle diventano altre celle valide e il testo perde senso. In una pagina le righe di solito iniziano a sinistra.'],
        ['Cerca il segnanumero', 'Le cifre usano le stesse celle delle lettere dalla a alla j. Solo il segno ⠼ fa leggere ⠼⠃⠚⠙ come 204 e non «bjd».'],
        ['Riconta i punti', 'Un punto in meno cambia la lettera: ⠃ è b, ⠁ è a. Il braille consumato si vede meglio con luce laterale.'],
    ],
    'faq_h2' => 'Domande e risposte',
    'faq' => [
        ['Come si traduce il braille in italiano?', 'Se è su carta, <a href=":photo">carica una foto</a>. Se hai i caratteri, incollali nel traduttore di questa pagina. Puoi anche scrivere ogni cella con i sei punti.'],
        ['Cosa c’è scritto in braille sulle scatole dei medicinali?', 'Di solito il nome del medicinale, spesso con il dosaggio. Nell’Unione europea il nome deve essere in braille sulla scatola.'],
        ['Il braille è uguale in tutte le lingue?', 'No. Le lettere dalla a alla z sono di solito le stesse, ma cambiano le lettere accentate, la punteggiatura e le abbreviazioni.'],
        ['Quale braille posso incollare?', 'Il braille Unicode, cioè i caratteri che sembrano punti (⠁⠃⠉). I file BRF lo salvano con normali caratteri da tastiera, che qui non vengono letti.'],
        ['Posso trasformare un testo in braille?', 'Sì. Tocca Testo → Braille o apri il <a href=":translator">traduttore braille</a>.'],
    ],
];
