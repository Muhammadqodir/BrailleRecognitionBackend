<?php

// The "braille to text" page. Values are HTML (our own text). Braille cells come from the site's own
// engine (public/translator/louis-worker.js) and read back to the text beside them.
return [
    'seo_title' => 'Braille a texto: traductor de braille a español',
    'seo_description' => 'Convierte braille a texto online. Pega el braille, escríbelo con los seis puntos o sube una foto y léelo en español. También inglés, francés, portugués y más idiomas.',
    'h1' => 'Traductor de braille a texto',
    'lead' => 'Convierte el braille en español que puedes leer. Pégalo, escríbelo con los seis puntos o sube una foto.',
    'paper_t' => '¿Tienes el braille en papel, en un cartel o en una caja?',
    'paper_p' => 'No hace falta escribirlo. Sube una foto y lee el texto.',
    'paper_a' => 'Subir una foto',
    'sample' => '⠢⠨⠏⠥⠑⠙⠑⠎ ⠇⠑⠑⠗ ⠑⠎⠞⠕⠢', // ¿Puedes leer esto?
    'ways_h2' => 'Tres formas de pasar braille a texto',
    'ways' => [
        ['Con una foto', 'Lo mejor para todo lo que está impreso en puntos: una página, una etiqueta, el cartel de una puerta. <a href=":photo">Sube una imagen</a> y el código se detecta solo.'],
        ['Pegándolo', 'Si el braille ya está en una pantalla (⠓⠕⠇⠁), cópialo en el recuadro de arriba. El texto aparece al momento.'],
        ['Punto a punto', 'Mira cada celda y pulsa los mismos puntos en el traductor; después, añade la celda. Los puntos 1, 2 y 3 bajan por la izquierda y 4, 5 y 6 por la derecha.'],
    ],
    'ex_h2' => 'Braille que puedes encontrar',
    'ex_try' => 'Abrir en el traductor',
    'examples' => [
        ['⠨⠝⠕ ⠞⠕⠉⠁⠗', 'No tocar', 'Un cartel de museo'],
        ['⠨⠎⠁⠇⠁ ⠼⠃⠚⠙', 'Sala 204', 'El cartel de una puerta. La celda antes de 204 es el signo de número'],
        ['⠖⠨⠋⠑⠇⠊⠵ ⠉⠥⠍⠏⠇⠑⠁⠻⠕⠎⠖', '¡Feliz cumpleaños!', 'Una tarjeta'],
        ['⠨⠏⠁⠗⠁⠉⠑⠞⠁⠍⠕⠇ ⠼⠑⠚⠚ ⠍⠛', 'Paracetamol 500 mg', 'Una caja de medicamento'],
    ],
    'signs_h2' => 'Letras y signos propios del español',
    'signs_p' => 'Las letras con tilde, la ü y la ñ tienen su propia celda. Las mayúsculas y los números llevan un signo delante. Los signos de apertura y cierre son la misma celda.',
    'signs' => [
        ['á', '⠷'],
        ['é', '⠮'],
        ['í', '⠌'],
        ['ó', '⠬'],
        ['ú', '⠾'],
        ['ü', '⠳'],
        ['ñ', '⠻'],
        ['A', '⠨⠁'],
        ['1', '⠼⠁'],
        ['.', '⠄'],
        [',', '⠂'],
        ['¿ ?', '⠢'],
        ['¡ !', '⠖'],
    ],
    'why_h2' => 'Si el texto sale mal',
    'why' => [
        ['Elige el idioma correcto', 'La misma celda puede ser una letra distinta en otro idioma. Elige el idioma en que se escribió el braille, no el tuyo.'],
        ['Comprueba que no esté al revés', 'Boca abajo, la mayoría de las celdas se convierten en otras válidas y el texto no tiene sentido. En una página, las líneas suelen empezar por la izquierda.'],
        ['Busca el signo de número', 'Las cifras usan las mismas celdas que las letras de la a a la j. Solo el signo ⠼ hace que ⠼⠃⠚⠙ sea 204 y no «bjd».'],
        ['Vuelve a contar los puntos', 'Un punto de menos cambia la letra: ⠃ es b y ⠁ es a. El braille gastado se ve mejor con luz lateral.'],
    ],
    'faq_h2' => 'Preguntas y respuestas',
    'faq' => [
        ['¿Cómo traduzco de braille a español?', 'Si lo tienes en papel, <a href=":photo">sube una foto</a>. Si lo tienes como caracteres, pégalos en el traductor de esta página. También puedes escribir cada celda con los seis puntos.'],
        ['¿Qué pone en braille en las cajas de medicamentos?', 'Normalmente el nombre del medicamento y a menudo la dosis. En la Unión Europea el nombre tiene que ir en braille en la caja.'],
        ['¿El braille es igual en todos los idiomas?', 'No. Las letras de la a a la z suelen coincidir, pero cambian las letras con tilde, la puntuación y las abreviaturas.'],
        ['¿Qué braille puedo pegar?', 'Braille Unicode, los caracteres que se ven como puntos (⠁⠃⠉). Los archivos BRF lo guardan con caracteres normales del teclado y aquí no se leen.'],
        ['¿Puedo pasar texto a braille?', 'Sí. Pulsa Texto → Braille o abre el <a href=":translator">traductor braille</a>.'],
    ],
];
