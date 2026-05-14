<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\Service;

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
    public function __construct(
        private LoggerInterface $logger, 
        private HttpClientInterface $httpClient,
        private readonly string $mosparoHost,
        private readonly string $mosparoUuid,
        private readonly string $mosparoPublicKey,
        private readonly string $mosparoPrivateKey,
    ) {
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
                var m;
                window.onload = function(){
                    m = new mosparo(
                           "%s", 
                           "%s", 
                           "%s",
                           "%s", 
                    );
                };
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
     * Validates a captcha response code against the hCaptcha-API.
     *
     * @param string $data The captcha response string to validate
     *
     * @throws TransportExceptionInterface
     * @throws ServerExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws DecodingExceptionInterface
     * @throws ClientExceptionInterface
     *
     * @return bool whether the captcha code is valid (pass) or not (reject)
     */
    public function validate(string $data): bool
    {
        $validationPayload = [
            'secret' => $this->captchaSecret,
            'response' => $data,
        ];
        $validationPayload = new FormDataPart($validationPayload);

        $validationRequest = $this->httpClient->request(
            'POST',
            'https://hcaptcha.com/siteverify',
            [
                'headers' => $validationPayload->getPreparedHeaders()->toArray(),
                'body' => $validationPayload->bodyToIterable(),
            ]
        );

        if (200 !== $validationRequest->getStatusCode()) {
            $this->logger->error('[RapidCaptcha] Captcha verify failed: '.$validationRequest->getStatusCode());

            return false;
        }
        $validationResponse = $validationRequest->toArray();

        return  $validationResponse['success'];
    }
}
