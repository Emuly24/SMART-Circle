<?php
/** The first thing a letter to a teacher or volunteer says: which subject we are asking about. @var string $subjects */
?>
<p class="letter__box letter__box--blue">We are asking for your help with <strong><?= e($subjects !== '' ? $subjects : 'the subject you know best') ?></strong>.
    If there is another subject you love more, choose that one instead: just tell us when you reply.</p>
