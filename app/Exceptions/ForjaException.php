<?php

namespace App\Exceptions;

use RuntimeException;

/** Algo que el jugador no puede hacer en la Forja; el mensaje se le enseña tal cual. */
class ForjaException extends RuntimeException
{
}
