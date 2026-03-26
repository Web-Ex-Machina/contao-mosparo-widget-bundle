<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\EventListener;

use Contao\Form;
use Contao\FormFieldModel;
use WEM\MosparoBundle\Service\MosparoService;

class CompileFormFieldsListener
{
    private MosparoService $captcha;

    public function __construct(MosparoService $captcha)
    {
        $this->captcha = $captcha;
    }

    public function __invoke(array $fields, string $formId, Form $form): array
    {
        $hasCaptcha = \count(array_filter(FormFieldModel::findPublishedByPid($form->id)->getModels(), static function (FormFieldModel $fieldModel) {
            return 'mosparo_captcha' === $fieldModel->type;
        })) > 0;

        if ($hasCaptcha) {
            $GLOBALS['TL_HEAD'][] = $this->captcha->getStylesHtml();
            $GLOBALS['TL_HEAD'][] = $this->captcha->getScriptHtml();
        }

        return $fields;
    }
}
