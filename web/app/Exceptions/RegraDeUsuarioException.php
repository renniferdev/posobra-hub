<?php

namespace App\Exceptions;

use DomainException;

/** Uma regra de negócio da gestão de usuários foi violada. A mensagem já é própria para mostrar na tela. */
class RegraDeUsuarioException extends DomainException {}
