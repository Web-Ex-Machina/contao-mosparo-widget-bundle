<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Widget;

use Contao\FormFieldModel;
use Contao\StringUtil;
use Contao\System;
use Contao\Widget;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use WEM\MosparoBundle\Service\MosparoService;

/**
 * Widget wrapper around the Mosparo
 *
 * @property int|string $pid
 * @property string|bool $mosparo_invisible
 * @property string      $mosparo_language
 * @property string|null $mosparo_messages
 * @property string|bool $mosparo_multistep
 * @property string|bool $mosparo_last_step
 */
class MosparoWidget extends Widget
{
    public const SESSION_KEY = 'wem_mosparo_steps';

    protected $blnSubmitInput = false;
    protected $blnForAttribute = true;
    protected $strPrefix = 'widget widget-mosparo-captcha';
    protected $strTemplate = 'form_mosparo_captcha';
    private ?MosparoService $captcha = null;

    public function __construct($arrAttributes = null)
    {
        parent::__construct($arrAttributes);

        $this->arrAttributes['required'] = true;
        $this->arrConfiguration['mandatory'] = true;
        $this->name = 'captcha-response';

        if (self::isBackendRequest()) {
            return;
        }

        $this->captcha = System::getContainer()->get(MosparoService::class);
    }

    public function getWidgetId(): string
    {
        // Unique per form field only: the per-box id is generated client-side, see public/mosparo-init.js
        return (string) $this->id;
    }

    public function validate(): void
    {
        if (null === $this->captcha) {
            return;
        }

        // Retrieve all data of the request
        $request = self::getRequest();
        $data = null !== $request ? $request->request->all() : [];
        $data = $this->captcha->filterFormData($data, $this->getFormFieldsSettings());

        if ($this->isMultiStep() && !$this->mosparo_last_step) {
            // Intermediate step: Mosparo stores a partial submission, it is verified with the whole data on the last step
            if (empty($data['_mosparo_submitToken'])) {
                $this->addMosparoError('missingPostVars');

                return;
            }

            $this->storeStep($data);

            return;
        }

        if (!isset($data['_mosparo_submitToken'], $data['_mosparo_validationToken'])) {
            $this->addMosparoError('missingPostVars');

            return;
        }

        if ($this->isMultiStep()) {
            $data = array_merge($this->getStoredStep()['data'] ?? [], $data);
        }

        try {
            if (!$this->captcha->validate($data, $this->captcha->getRequiredFieldNames($data, $this->getFormFieldsSettings()))) {
                $this->addMosparoError('invalid');

                return;
            }
        } catch (\Exception $exception) {
            // Already logged by the service
            $this->addMosparoError('failed');

            return;
        }

        if ($this->isMultiStep()) {
            $this->clearStoredStep();
        }
    }

    public function generate(): string
    {
        if (null === $this->captcha) {
            return '';
        }

        return $this->captcha->getCaptchaHtml($this->getWidgetId(), $this->class, $this->getMosparoOptions());
    }

    /**
     * Options of the mosparo frontend constructor, from the form field settings.
     */
    public function getMosparoOptions(): array
    {
        $options = [];
        $language = $this->getMosparoLanguage();

        if ('' !== $language) {
            $options['language'] = $language;
        }

        if ($this->mosparo_invisible) {
            $options['forceInvisible'] = true;
        }

        $messages = [];

        foreach (StringUtil::deserialize($this->mosparo_messages, true) as $message) {
            if (!empty($message['key']) && isset($message['value']) && '' !== $message['value']) {
                $messages[$message['key']] = $message['value'];
            }
        }

        if ([] !== $messages && '' !== $language) {
            // The frontend picks the messages from the browser locales: give them for the full and the short locale
            $options['customMessages'] = [$language => $messages];
            $options['customMessages'][strtok($language, '_')] = $messages;
        }

        if ($this->isMultiStep()) {
            $options['isMultiStepForm'] = true;
            $options['isLastStep'] = (bool) $this->mosparo_last_step;
            $options['submitToken'] = (string) ($this->getStoredStep()['submitToken'] ?? '');
        }

        return $options;
    }

    private function getMosparoLanguage(): string
    {
        $language = (string) $this->mosparo_language;

        if ('' === $language) {
            $request = self::getRequest();
            $language = null !== $request ? $request->getLocale() : (string) ($GLOBALS['TL_LANGUAGE'] ?? '');
        }

        return str_replace('-', '_', $language);
    }

    private function isMultiStep(): bool
    {
        return (bool) $this->mosparo_multistep;
    }

    private function addMosparoError(string $key): void
    {
        $this->class = 'error';
        $this->addError($GLOBALS['TL_LANG']['ERR']['mosparo_captcha'][$key] ?? $key);
    }

    /**
     * Rows of the published fields of the form (name, type, class).
     */
    private function getFormFieldsSettings(): array
    {
        $fields = FormFieldModel::findPublishedByPid((int) $this->pid);

        return null !== $fields ? $fields->fetchAll() : [];
    }

    private function getStoredStep(): array
    {
        $session = self::getSession();

        if (null === $session) {
            return [];
        }

        return $session->get(self::SESSION_KEY, [])[(int) $this->pid] ?? [];
    }

    private function storeStep(array $data): void
    {
        $session = self::getSession();

        if (null === $session) {
            return;
        }

        $steps = $session->get(self::SESSION_KEY, []);
        $submitToken = $data['_mosparo_submitToken'];
        unset($data['_mosparo_submitToken'], $data['_mosparo_validationToken']);

        $steps[(int) $this->pid] = [
            'submitToken' => $submitToken,
            'data' => array_merge($steps[(int) $this->pid]['data'] ?? [], $data),
        ];

        $session->set(self::SESSION_KEY, $steps);
    }

    private function clearStoredStep(): void
    {
        $session = self::getSession();

        if (null === $session) {
            return;
        }

        $steps = $session->get(self::SESSION_KEY, []);
        unset($steps[(int) $this->pid]);
        $session->set(self::SESSION_KEY, $steps);
    }

    private static function getSession(): ?SessionInterface
    {
        $request = self::getRequest();

        return null !== $request && $request->hasSession() ? $request->getSession() : null;
    }

    private static function isBackendRequest(): bool
    {
        return System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(self::getRequest() ?? Request::create(''));
    }

    private static function getRequest(): ?Request
    {
        $requestStack = System::getContainer()->get('request_stack', ContainerInterface::NULL_ON_INVALID_REFERENCE);

        return null !== $requestStack ? $requestStack->getCurrentRequest() : null;
    }
}
