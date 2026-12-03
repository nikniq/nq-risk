<?php

namespace App\Game;

use RuntimeException;

/** Thrown when a player attempts a move the rules do not allow. */
class GameRuleException extends RuntimeException {}
