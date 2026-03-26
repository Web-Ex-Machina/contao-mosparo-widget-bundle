<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Widget;

use Contao\Controller;
use Contao\FormFieldModel;
use Contao\System;
use Contao\Widget;
use WEM\MosparoBundle\Service\MosparoService;

/**
 * Widget wrapper around the Mosparo
 */
class MosparoWidget extends Widget
{
    /**
     * The CSS class prefix.
     *
     * @var string
     */
    protected $strPrefix = 'widget widget-recaptcha';

    /**
     * Template.
     *
     * @var string
     */
    protected $strTemplate = 'mosparo_captcha';

    private MosparoService $captcha;

    public function __construct($arrAttributes = null)
    {
        parent::__construct($arrAttributes);

        $this->arrAttributes['required'] = true;
        $this->arrConfiguration['mandatory'] = true;
        $this->name = 'captcha-response';

        // @phpstan-ignore-next-line
        if (TL_MODE === 'BE') {
            return;
        }

        $this->captcha = System::getContainer()->get(MosparoService::class);
    }

    public function validate(): void
    {
        // In case the value was set programmatically because of AJAX etc.
        $_POST = empty($_POST) ? Controller::getContainer()->get('request_stack')->getCurrentRequest()->request->all() : $_POST;

        if (!isset($_POST['mosparo-captcha'])) {
            $this->class = 'error';
            $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['noPostVar']);

            return;
        }

        $captchaResponse = $_POST['mosparo-captcha'];

        try {
            $codeValid = $this->captcha->validate($captchaResponse);

            if (!$codeValid) {
                $this->class = 'error';
                $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['invalid']);
            }
        } catch (\Exception $exception) {
            $logger = System::getContainer()->get('logger');
            $logger->error('[Mosparo] Captcha validation failed with '.$exception->getMessage(), $exception->getTrace());

            $this->class = 'error';
            $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['failed']);
        }
    }

    public function generate()
    {
        // @phpstan-ignore-next-line
        if (TL_MODE === 'BE') {
            return '';
        }

        $id = 'captcha'.FormFieldModel::findById($this->id)->pid;

        return $this->captcha->getCaptchaHtml($id, $this->class, $this->getAttributes(), $this->arrConfiguration['captcha_theme'], $this->arrConfiguration['captcha_size'], $this->arrConfiguration['captcha_type']);
    }
}
