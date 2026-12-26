<?php

namespace Shiplico\SymfonyBundle\Webhook;

use Shiplico\Exception\SignatureVerificationException;
use Shiplico\Webhook;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Webhook\Client\AbstractRequestParser;
use Symfony\Component\Webhook\Exception\RejectWebhookException;

/**
 * Checks the signature of a message, then reads it.
 *
 * @internal
 */
final class ShiplicoRequestParser extends AbstractRequestParser
{
    protected function getRequestMatcher(): RequestMatcherInterface
    {
        return new MethodRequestMatcher('POST');
    }

    protected function doParse(Request $request, #[\SensitiveParameter] string $secret): ShiplicoRemoteEvent
    {
        /** @var array<string, list<string>> $headers */
        $headers = $request->headers->all();

        try {
            return new ShiplicoRemoteEvent(Webhook::constructEvent($request->getContent(), $headers, $secret));
        } catch (SignatureVerificationException $exception) {
            throw new RejectWebhookException(Response::HTTP_UNAUTHORIZED, $exception->getMessage(), $exception);
        }
    }
}
