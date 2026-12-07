<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Widget;

use Contao\Controller;
use Contao\System;
use Contao\Widget;
use Symfony\Component\DependencyInjection\ContainerInterface;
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
        // The same form can be rendered several times on a page, so each box needs its own id
        return $this->id . '-' . bin2hex(random_bytes(4));
    }

    public function validate(): void
    {
        // Retrieve all data of the request
        $request = static::getRequest();
        $data = $request->request->all();

        if (!isset($data['_mosparo_submitToken']) || !isset($data['_mosparo_validationToken'])) {
            $this->class = 'error';
            $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha']['missingPostVars']);

            return;
        }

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

    private static function getRequest(): ?Request
    {
        $requestStack = System::getContainer()->get('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE);

        return null !== $requestStack ? $requestStack->getCurrentRequest() : null;
    }
}
