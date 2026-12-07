<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Service;

use Mosparo\ApiClient\Client as MosparoApi;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MosparoService
{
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
        $this->mosparoHost = $mosparoHost;
        $this->mosparoUuid = $mosparoUuid;
        $this->mosparoPublicKey = $mosparoPublicKey;
        $this->mosparoPrivateKey = $mosparoPrivateKey;
    }

    public function getStylesHtml(): string
    {
        return sprintf('<link href="%s/build/mosparo-frontend.css" rel="stylesheet">', $this->mosparoHost);
    }

    public function getScriptHtml(): string
    {
        return sprintf('<script src="%s/build/mosparo-frontend.js" defer></script>', $this->mosparoHost);
    }

    public function getCaptchaHtml(string $id, ?string $class = null, string $attributes = ''): string
    {
        $id = sprintf("mosparo-box-%s", $id);

        // @todo: add attributes
        // @todo: add mosparo options

        return sprintf('
            <div id="%s" class="%s"></div>
            <script>
                (function () {
                    var init = function () {
                        new mosparo("%s", "%s", "%s", "%s");
                    };

                    // The snippet can be injected after page load (e.g. when a modal refreshes its content)
                    if ("complete" === document.readyState) {
                        init();
                    } else {
                        window.addEventListener("load", init);
                    }
                })();
            </script>
            ',
            $id,
            $class,
            $id,
            $this->mosparoHost,
            $this->mosparoUuid,
            $this->mosparoPublicKey
        );
    }

    /**
     * Validates a captcha response code.
     *
     * @param array $data The captcha response string to validate
     *
     * @return bool whether the captcha code is valid (pass) or not (reject)
     */
    public function validate(array $data): bool
    {
        $client = new MosparoApi(
            $this->mosparoHost, 
            $this->mosparoPublicKey, 
            $this->mosparoPrivateKey
        );

        $mosparoSubmitToken = $data['_mosparo_submitToken'];
        $mosparoValidationToken = $data['_mosparo_validationToken'];

        $result = $client->verifySubmission($data, $mosparoSubmitToken, $mosparoValidationToken);

        if ($result->isSubmittable()) {
            return true;
        }

        throw new \Exception(implode(', ', $result->getIssues()));
    }
}
