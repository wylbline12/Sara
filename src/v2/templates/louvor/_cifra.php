<?php

use ChurchCRM\Utils\InputUtils;

/** @var list<array{acordes: bool, partes: list<array{acorde: bool, texto: string}>}> $linhasDaCifra */
?>
<pre class="louvor-cifra"><?php foreach ($linhasDaCifra as $linha) :
    ?><span class="<?= $linha['acordes'] ? 'louvor-linha-acordes' : 'louvor-linha' ?>"><?php
    foreach ($linha['partes'] as $parte) {
        echo $parte['acorde'] ? '<b class="louvor-acorde">' . InputUtils::escapeHTML($parte['texto']) . '</b>' : InputUtils::escapeHTML($parte['texto']);
    }
    ?></span>
<?php endforeach; ?></pre>
