<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Widget;

use Contao\Controller;
use Contao\FormFieldModel;
use Contao\System;
use Contao\Widget;
use Symfony\Component\HttpFoundation\Request;
use WEM\MosparoBundle\Service\MosparoService;

/**
 * Widget wrapper around the Mosparo
 */
class MosparoWidget extends Widget
{
    protected $blnSubmitInput = false;
    protected $blnForAttribute = true;
    protected $strPrefix = 'widget widget-mosparo-captcha';
    protected $strTemplate = 'form_mosparo_captcha';
    private MosparoService $captcha;

    public function __construct($arrAttributes = null)
    {
        parent::__construct($arrAttributes);

        $this->arrAttributes['required'] = true;
        $this->arrConfiguration['mandatory'] = true;
        $this->name = 'captcha-response';

        // @phpstan-ignore-next-line
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create(''))) { 
            return;
        }

        $this->captcha = System::getContainer()->get(MosparoService::class);
    }

    public function getWidgetId(): string
    {
        return 'mosparo-box' . FormFieldModel::findById($this->id)->pid;
    }

    public function validate(): void
    {
        // In case the value was set programmatically because of AJAX etc.
        $_POST = empty($_POST) ? Controller::getContainer()->get('request_stack')->getCurrentRequest()->request->all() : $_POST;

        if (!isset($_POST['_mosparo_submitToken']) || !isset($_POST['_mosparo_validationToken'])) {
            $this->class = 'error';
            $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['missingPostVars']);

            return;
        }

        $data = array_merge($_POST, $_SESSION['FORM_DATA']);

        try {
            $codeValid = $this->captcha->validate($data);

            if (!$codeValid) {
                $this->class = 'error';
                $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['invalid']);
            }
        } catch (\Exception $exception) {
            $this->class = 'error';
            $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['failed']);
        }
    }

    public function generate(): string
    {
        // @phpstan-ignore-next-line
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest() ?? Request::create(''))) {
            return '';
        }

        return $this->captcha->getCaptchaHtml($this->getWidgetId(), $this->class, $this->getAttributes());
    }
}
