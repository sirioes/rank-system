<?php

declare(strict_types=1);

namespace App\Http\Documentation;

use App\Http\Errors\ApiErrorRenderer;
use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ObjectType as OpenApiObject;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Support\Str;

final class ApiErrorResponseExtension extends ExceptionToResponseExtension
{
    private const string DESCRIPTION = 'Error dengan format {detail, code}';

    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && ApiErrorRenderer::documented($type->name) !== null;
    }

    public function toResponse(Type $type): ?Response
    {
        $documented = $type instanceof ObjectType ? ApiErrorRenderer::documented($type->name) : null;
        if ($documented === null) {
            return null;
        }

        $body = new OpenApiObject;
        $body->addProperty('detail', new StringType);
        $body->addProperty('code', new StringType);
        $body->setRequired(['detail', 'code']);

        $schema = Schema::fromType($body);
        if (! $schema instanceof Schema) {
            return null;
        }

        return Response::make($documented[0])
            ->setDescription(self::DESCRIPTION)
            ->setContent('application/json', $schema);
    }

    public function reference(ObjectType $type): Reference
    {
        return new Reference('responses', Str::start($type->name, '\\'), $this->components);
    }
}
