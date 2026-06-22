<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Runtime.php';

use Animalab\ODE\ChainUseCase;
use Animalab\ODE\ErrorOutput;
use Animalab\ODE\GuardRejectedError;
use Animalab\ODE\SequenceUseCase;
use Animalab\ODE\UseCase;
use Animalab\ODE\ValueOutput;

$direct = new UseCase(fn(string $param) => "spotlight:$param");
$directOutput = $direct->process('pikachu');
assert($directOutput instanceof ValueOutput);

$chain = new ChainUseCase(
    new UseCase(fn(string $param) => 'bulbasaur'),
    fn(string $result, string $param) => "$result vs ivysaur",
);
assert($chain->process('ignored') instanceof ValueOutput);

$sequence = new SequenceUseCase(fn(string $item) => $item);
assert($sequence->process(['bulbasaur', 'charmander', 'squirtle']) instanceof ValueOutput);

$guarded = new UseCase(
    fn(array $param) => "{$param[0]} vs {$param[1]}",
    function (array $param): void {
        if ($param[0] === $param[1]) {
            throw new GuardRejectedError('comparison requires distinct entries');
        }
    }
);
assert($guarded->process(['pikachu', 'pikachu']) instanceof ErrorOutput);

echo "php-ode runtime tests passed\n";
