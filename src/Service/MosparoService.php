<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Service;

use Contao\CoreBundle\Monolog\ContaoContext;
use Mosparo\ApiClient\Client as MosparoApi;
use Mosparo\ApiClient\VerificationResult;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MosparoService
{
    /**
     * Contao form field types holding a text the Mosparo frontend verifies.
     */
    public const VERIFIABLE_FIELD_TYPES = ['text', 'textarea'];

    /**
     * Contao form field types the Mosparo frontend ignores (password, file, hidden, checkbox, radio, submit inputs).
     * Their values must not be sent to the API, or the form signature does not match.
     */
    public const IGNORED_FIELD_TYPES = ['password', 'upload', 'hidden', 'checkbox', 'radio', 'submit', 'mosparo_captcha'];

    /**
     * Hidden inputs added by Contao to every form.
     */
    public const IGNORED_FIELD_NAMES = ['FORM_SUBMIT', 'REQUEST_TOKEN', 'MAX_FILE_SIZE'];

    /**
     * CSS class to manually exclude a field from the Mosparo verification.
     */
    public const IGNORED_FIELD_CLASS = 'mosparo__ignored-field';

    private LoggerInterface $logger;
    private HttpClientInterface $httpClient;
    private string $mosparoHost;
    private string $mosparoUuid;
    private string $mosparoPublicKey;
    private string $mosparoPrivateKey;

    public function __construct(
        LoggerInterface $logger,
        HttpClientInterface $httpClient,
        string $mosparoHost,
        string $mosparoUuid,
        string $mosparoPublicKey,
        string $mosparoPrivateKey
    ) {
        $this->logger = $logger;
        $this->httpClient = $httpClient;
        $this->mosparoHost = rtrim($mosparoHost, '/');
        $this->mosparoUuid = $mosparoUuid;
        $this->mosparoPublicKey = $mosparoPublicKey;
        $this->mosparoPrivateKey = $mosparoPrivateKey;
    }

    public function getHost(): string
    {
        return $this->mosparoHost;
    }

    public function getStylesHtml(): string
    {
        return sprintf('<link href="%s/resources/%s.css" rel="stylesheet">', $this->mosparoHost, $this->mosparoUuid);
    }

    public function getScriptHtml(): string
    {
        return sprintf('<script src="%s/build/mosparo-frontend.js" defer></script>', $this->mosparoHost);
    }

    /**
     * Returns the captcha box. It is initialized by the bundle script (no inline script, so it works with a CSP).
     *
     * @param array $options Options given to the mosparo frontend constructor (language, forceInvisible, ...)
     */
    public function getCaptchaHtml(string $id, ?string $class = null, array $options = []): string
    {
        return sprintf(
            '<div data-mosparo-box="mosparo-box-%s" data-mosparo-host="%s" data-mosparo-uuid="%s" data-mosparo-public-key="%s" data-mosparo-options="%s" class="%s"></div>',
            htmlspecialchars($id, ENT_QUOTES),
            htmlspecialchars($this->mosparoHost, ENT_QUOTES),
            htmlspecialchars($this->mosparoUuid, ENT_QUOTES),
            htmlspecialchars($this->mosparoPublicKey, ENT_QUOTES),
            htmlspecialchars((string) json_encode((object) $options), ENT_QUOTES),
            htmlspecialchars((string) $class, ENT_QUOTES)
        );
    }

    /**
     * Removes the values the Mosparo frontend does not send to the API (ignored fields and Contao hidden inputs).
     *
     * @param array $data           The submitted data
     * @param array $fieldsSettings The rows of the form fields (name, type, class)
     */
    public function filterFormData(array $data, array $fieldsSettings): array
    {
        foreach (self::IGNORED_FIELD_NAMES as $name) {
            unset($data[$name]);
        }

        foreach ($fieldsSettings as $field) {
            $name = (string) ($field['name'] ?? '');

            if ('' === $name || !self::isIgnoredField($field)) {
                continue;
            }

            unset($data[$name]);

            // The password widget also has a confirmation input
            if ('password' === ($field['type'] ?? '')) {
                unset($data[$name.'_confirm']);
            }
        }

        return $data;
    }

    /**
     * Returns the names of the fields that must have been verified by Mosparo.
     *
     * @param array $data           The filtered data
     * @param array $fieldsSettings The rows of the form fields (name, type, class)
     */
    public function getRequiredFieldNames(array $data, array $fieldsSettings): array
    {
        $names = [];

        foreach ($fieldsSettings as $field) {
            $name = (string) ($field['name'] ?? '');

            if ('' === $name
                || !\in_array($field['type'] ?? '', self::VERIFIABLE_FIELD_TYPES, true)
                || self::isIgnoredField($field)
                || !\array_key_exists($name, $data)
            ) {
                continue;
            }

            // An empty value holds no content to check
            if (\is_string($data[$name]) && '' === trim($data[$name])) {
                continue;
            }

            $names[] = $name;
        }

        return $names;
    }

    /**
     * Validates a submission.
     *
     * @param array $data               The filtered data, including the "_mosparo_*" tokens
     * @param array $requiredFieldNames Fields which must have been verified as valid
     *
     * @throws \Exception when the Mosparo API can not be reached or answers with an error
     *
     * @return bool whether the submission is valid (pass) or not (reject)
     */
    public function validate(array $data, array $requiredFieldNames = []): bool
    {
        $client = new MosparoApi(
            $this->mosparoHost,
            $this->mosparoPublicKey,
            $this->mosparoPrivateKey
        );

        try {
            $result = $client->verifySubmission($data, $data['_mosparo_submitToken'] ?? null, $data['_mosparo_validationToken'] ?? null);
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('Mosparo verification failed (%s): %s', $this->mosparoHost, $exception->getMessage()),
                ['contao' => new ContaoContext(__METHOD__, ContaoContext::ERROR), 'exception' => $exception]
            );

            throw new \Exception('Mosparo verification failed', 0, $exception);
        }

        if (!$result->isSubmittable()) {
            $this->logger->info(
                sprintf('Mosparo rejected a submission: %s', $this->formatIssues($result->getIssues())),
                ['contao' => new ContaoContext(__METHOD__, ContaoContext::GENERAL)]
            );

            return false;
        }

        // Bypass protection: a valid submission is not enough, every field must have been verified by Mosparo
        $notVerified = [];

        foreach ($requiredFieldNames as $name) {
            if (VerificationResult::FIELD_VALID !== $result->getVerifiedField($name)) {
                $notVerified[] = $name;
            }
        }

        if ([] !== $notVerified) {
            $this->logger->info(
                sprintf('Mosparo rejected a submission: fields not verified (%s)', implode(', ', $notVerified)),
                ['contao' => new ContaoContext(__METHOD__, ContaoContext::GENERAL)]
            );

            return false;
        }

        return true;
    }

    private static function isIgnoredField(array $field): bool
    {
        if (\in_array($field['type'] ?? '', self::IGNORED_FIELD_TYPES, true)) {
            return true;
        }

        return \in_array(self::IGNORED_FIELD_CLASS, preg_split('/\s+/', (string) ($field['class'] ?? '')) ?: [], true);
    }

    private function formatIssues(array $issues): string
    {
        return implode(', ', array_map(static function ($issue): string {
            return \is_array($issue) ? (string) ($issue['message'] ?? json_encode($issue)) : (string) $issue;
        }, $issues));
    }
}
