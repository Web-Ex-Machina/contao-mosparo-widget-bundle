<?php

declare(strict_types=1);

/**
 * Table tl_form_field
 */
$GLOBALS['TL_DCA']['tl_form_field']['palettes']['mosparo_captcha'] = '{type_legend},type,label;{mosparo_legend},mosparo_invisible,mosparo_language,mosparo_messages,mosparo_multistep;{expert_legend:hide},class,tabindex';
$GLOBALS['TL_DCA']['tl_form_field']['palettes']['__selector__'][] = 'mosparo_multistep';
$GLOBALS['TL_DCA']['tl_form_field']['subpalettes']['mosparo_multistep'] = 'mosparo_last_step';

$GLOBALS['TL_DCA']['tl_form_field']['fields']['mosparo_invisible'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['mosparo_language'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 16, 'rgxp' => 'alnum', 'tl_class' => 'w50'],
    'sql' => "varchar(16) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['mosparo_messages'] = [
    'exclude' => true,
    'inputType' => 'keyValueWizard',
    'eval' => ['tl_class' => 'clr'],
    'sql' => 'blob NULL',
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['mosparo_multistep'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'tl_class' => 'clr w50'],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['mosparo_last_step'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50'],
    'sql' => "char(1) NOT NULL default ''",
];
