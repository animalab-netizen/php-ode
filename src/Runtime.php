<?php

declare(strict_types=1);

namespace Animalab\ODE;

final class Runtime
{
}

final class ValueOutput
{
    public function __construct(public mixed $value)
    {
    }
}

final class ErrorOutput
{
    public function __construct(public \Throwable $error)
    {
    }
}

final class EmptyOutput
{
}

final class Outputs
{
    public static function value(mixed $value): ValueOutput
    {
        return new ValueOutput($value);
    }

    public static function error(\Throwable $error): ErrorOutput
    {
        return new ErrorOutput($error);
    }

    public static function empty(): EmptyOutput
    {
        return new EmptyOutput();
    }
}

class GuardRejectedError extends \RuntimeException
{
}

class ConnectionError extends \RuntimeException
{
}

class HttpError extends \RuntimeException
{
}

class UnexpectedResponseError extends \RuntimeException
{
}

class UseCase
{
    public function __construct(
        private readonly \Closure $execute,
        private readonly ?\Closure $guard = null,
    ) {
    }

    public function process(mixed $param): ValueOutput|ErrorOutput|EmptyOutput
    {
        try {
            if ($this->guard !== null) {
                ($this->guard)($param);
            }

            return Outputs::value(($this->execute)($param));
        } catch (\Throwable $error) {
            return Outputs::error($error);
        }
    }
}

class ChainUseCase
{
    public function __construct(
        private readonly UseCase $first,
        private readonly \Closure $second,
    ) {
    }

    public function process(mixed $param): ValueOutput|ErrorOutput|EmptyOutput
    {
        $firstOutput = $this->first->process($param);
        if ($firstOutput instanceof ErrorOutput) {
            return Outputs::error($firstOutput->error);
        }
        if ($firstOutput instanceof EmptyOutput) {
            return Outputs::empty();
        }

        try {
            return Outputs::value(($this->second)($firstOutput->value, $param));
        } catch (\Throwable $error) {
            return Outputs::error($error);
        }
    }
}

class SequenceUseCase
{
    public function __construct(private readonly \Closure $step)
    {
    }

    public function process(array $values): ValueOutput|ErrorOutput|EmptyOutput
    {
        if ($values === []) {
            return Outputs::empty();
        }

        try {
            return Outputs::value(array_map($this->step, $values));
        } catch (\Throwable $error) {
            return Outputs::error($error);
        }
    }
}

class UseCaseDispatcher
{
    public function dispatch(mixed $param, UseCase $useCase, ?callable $publish = null): ValueOutput|ErrorOutput|EmptyOutput
    {
        $output = $useCase->process($param);
        if ($publish !== null) {
            $publish($output);
        }
        return $output;
    }
}
