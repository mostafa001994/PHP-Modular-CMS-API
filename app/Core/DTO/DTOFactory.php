<?php

declare(strict_types=1);

namespace App\Core\DTO;

use InvalidArgumentException;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

final class DTOFactory
{
    public static function create(
        string $dtoClass,
        array $data
    ): DataTransferObject {
        if (!class_exists($dtoClass)) {
            throw new InvalidArgumentException(
                "DTO class does not exist: {$dtoClass}"
            );
        }

        $reflection = new ReflectionClass($dtoClass);

        if (
            !$reflection->isSubclassOf(DataTransferObject::class)
            || $reflection->isAbstract()
        ) {
            throw new InvalidArgumentException(
                'The provided class must be a concrete DTO.'
            );
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            if ($data !== []) {
                throw new InvalidArgumentException(
                    'This DTO does not accept any data.'
                );
            }

            return $reflection->newInstance();
        }

        $parameters = $constructor->getParameters();
        $allowedKeys = [];

        foreach ($parameters as $parameter) {
            if ($parameter->isVariadic()) {
                throw new InvalidArgumentException(
                    'Variadic DTO constructor parameters are not supported.'
                );
            }

            $allowedKeys[] = $parameter->getName();
        }

        $unknownKeys = array_diff(
            array_keys($data),
            $allowedKeys
        );

        if ($unknownKeys !== []) {
            throw new InvalidArgumentException(
                'Unknown DTO fields: ' . implode(', ', $unknownKeys)
            );
        }

        $arguments = [];

        foreach ($parameters as $parameter) {
            $name = $parameter->getName();

            if (!array_key_exists($name, $data)) {
                if ($parameter->isDefaultValueAvailable()) {
                    continue;
                }

                throw new InvalidArgumentException(
                    "Missing required DTO field: {$name}"
                );
            }

            $value = $data[$name];

            if (!self::matchesType($value, $parameter->getType(), $parameter)) {
                throw new InvalidArgumentException(
                    "Invalid type for DTO field: {$name}"
                );
            }

            $arguments[$name] = $value;
        }

        return $reflection->newInstanceArgs($arguments);
    }

    private static function matchesType(
        mixed $value,
        ?ReflectionType $type,
        ReflectionParameter $parameter
    ): bool {
        if ($type === null) {
            return true;
        }

        if ($type instanceof ReflectionUnionType) {
            foreach ($type->getTypes() as $unionType) {
                if (self::matchesType($value, $unionType, $parameter)) {
                    return true;
                }
            }

            return false;
        }

        if ($type instanceof ReflectionIntersectionType) {
            foreach ($type->getTypes() as $intersectionType) {
                if (!self::matchesType($value, $intersectionType, $parameter)) {
                    return false;
                }
            }

            return true;
        }

        if (!$type instanceof ReflectionNamedType) {
            return false;
        }

        if ($value === null) {
            return $type->allowsNull();
        }

        $name = $type->getName();

        if (!$type->isBuiltin()) {
            $declaringClass = $parameter->getDeclaringClass();

            $className = match ($name) {
                'self', 'static' => $declaringClass?->getName() ?? $name,
                'parent' => $declaringClass?->getParentClass()->getName() ?? $name,
                default => $name,
            };

            return $value instanceof $className;
        }

        return match ($name) {
            'mixed' => true,
            'int' => is_int($value),
            'float' => is_float($value) || is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'array' => is_array($value),
            'object' => is_object($value),
            'iterable' => is_iterable($value),
            'callable' => is_callable($value),
            'null' => $value === null,
            'true' => $value === true,
            'false' => $value === false,
            'resource' => is_resource($value),
            default => false,
        };
    }
}
