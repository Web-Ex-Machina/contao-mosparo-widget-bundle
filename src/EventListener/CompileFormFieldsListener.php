<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\EventListener;

use Contao\CoreBundle\Routing\ResponseContext\Csp\CspHandler;
use Contao\Form;
use Contao\FormFieldModel;
use WEM\MosparoBundle\Service\MosparoService;

class CompileFormFieldsListener
{
    private MosparoService $captcha;

    /**
     * @var object|null The response context accessor (Contao 4.13+)
     */
    private ?object $responseContextAccessor;

    public function __construct(MosparoService $captcha, ?object $responseContextAccessor = null)
    {
        $this->captcha = $captcha;
        $this->responseContextAccessor = $responseContextAccessor;
    }

    public function __invoke(array $fields, string $formId, Form $form): array
    {
        $hasCaptcha = [] !== array_filter($fields, static function ($fieldModel): bool {
            return $fieldModel instanceof FormFieldModel && 'mosparo_captcha' === $fieldModel->type;
        });

        if ($hasCaptcha) {
            $GLOBALS['TL_HEAD']['mosparo_styles'] = $this->captcha->getStylesHtml();
            $GLOBALS['TL_HEAD']['mosparo_script'] = $this->captcha->getScriptHtml();
            $GLOBALS['TL_JAVASCRIPT']['mosparo_init'] = 'bundles/mosparo/mosparo-init.js|static';

            $this->allowMosparoHost();
        }

        return $fields;
    }

    /**
     * Adds the Mosparo host to the Content Security Policy of the page, when Contao sends one (Contao 5.3+).
     */
    private function allowMosparoHost(): void
    {
        if (null === $this->responseContextAccessor || !class_exists(CspHandler::class)) {
            return;
        }

        $responseContext = $this->responseContextAccessor->getResponseContext();

        if (null === $responseContext || !$responseContext->has(CspHandler::class)) {
            return;
        }

        $csp = $responseContext->get(CspHandler::class);

        foreach (['script-src', 'style-src', 'connect-src', 'img-src'] as $directive) {
            $csp->addSource($directive, $this->captcha->getHost());
        }
    }
}
