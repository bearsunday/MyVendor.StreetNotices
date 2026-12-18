<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Error;

use BEAR\QiqModule\QiqErrorPage;
use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;
use BEAR\Resource\Exception\ResourceNotFoundException;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use BEAR\Sunday\Extension\Transfer\TransferInterface;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

use function crc32;
use function parse_url;
use function preg_match;
use function sprintf;

use const PHP_URL_PATH;

/**
 * Renders templates/Error.php with what the sentence and the link back depend on: the status, whether a form was sent,
 * and whether the page belongs to the office. The exception's message is not shown.
 */
final class ErrorPageHandler implements ErrorInterface
{
    private const string OFFICE_PATH = '#^/(office-|notice-edit$|notice-delete$)#';

    public function __construct(
        private readonly QiqErrorPage $errorPage,
        private readonly TransferInterface $transfer,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function handle(Throwable $e, Request $request): ErrorInterface
    {
        $code = $this->code($e);
        if ($code >= Code::ERROR) {
            $this->logger->error(sprintf('logref:%s %s', crc32((string) $e), (string) $e));
        }

        $this->errorPage->code = $code;
        $this->errorPage->body = [
            'status' => [
                'code' => $code,
                'posted' => $request->method === 'post',
                'office' => preg_match(self::OFFICE_PATH, (string) parse_url($request->path, PHP_URL_PATH)) === 1,
            ],
        ];

        return $this;
    }

    #[Override]
    public function transfer(): void
    {
        ($this->transfer)($this->errorPage, []);
    }

    private function code(Throwable $e): int
    {
        if ($e instanceof ResourceNotFoundException || $e instanceof BadRequestException) {
            return (int) $e->getCode();
        }

        return Code::SERVICE_UNAVAILABLE;
    }
}
