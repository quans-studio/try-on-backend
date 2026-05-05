<?php

namespace App\Exceptions;

use App\Enums\System\InternalErrorCode;
use App\Support\Helpers\Boilerplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApplicationLogicException extends RuntimeException
{
    protected ?InternalErrorCode $errorCode = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $additionalData = null;

    /**
     * @param array<string, mixed>|null $additionalData
     */
    public function __construct(
        InternalErrorCode|string $message,
        int                      $code = Response::HTTP_INTERNAL_SERVER_ERROR,
        ?array                   $additionalData = null,
        ?Throwable               $previous = null
    ) {
        if ($message instanceof InternalErrorCode) {
            $this->errorCode = $message;

            $message = $this->errorCode->getLabel();
            $code = $this->errorCode->getStatusCode();
        }

        $this->additionalData = $additionalData;

        parent::__construct(message: $message, code: $code, previous: $previous);
    }

    public function render(Request $request): ?JsonResponse
    {
        if ((new Boilerplate)->requestWantsJson($request)) {
            $data = array_merge(
                ['message' => $this->getMessage()],
                $this->getErrorCode(),
                $this->getAdditionalData(),
                $this->getDebugData(),
            );

            return response()->json($data, $this->getCode());
        }

        return null;
    }

    /**
     * @return array<string, int>
     */
    protected function getErrorCode(): array
    {
        return $this->errorCode
            ? ['error_code' => $this->errorCode->value]
            : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getAdditionalData(): array
    {
        return $this->additionalData
            ? ['data' => $this->additionalData]
            : [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getDebugData(): array
    {
        return App::hasDebugModeEnabled()
            ? array_merge([
                'exception' => static::class,
                'file' => $this->file,
                'line' => $this->line,
            ])
            : [];
    }
}
