<?php
/**
 * @var int $code
 * @var bool $posted A form was sent
 * @var bool $office The page belongs to the office
 */
$sentence = match (true) {
    $code === 400 && $posted => '題名と本文を入れてください。題名は 50 文字まで、本文は 1,000 文字までです',
    $code === 400, $code === 404 => 'そのページは見つかりません',
    $code === 403 => 'この操作はできませんでした。画面を開き直して、もう一度お試しください',
    default => 'うまくいきませんでした。しばらくしてからもう一度お試しください',
};
?>
{{ setLayout($office ? 'layout/Office' : 'layout/Default') }}
{{ setBlock('title') ~}}商店街のお知らせ{{ endBlock() }}
{{= render('partial/Message', ['message' => $sentence, 'office' => $office]) }}
