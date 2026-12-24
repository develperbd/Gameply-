<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Policies;

use Gameply\SolitaireClassic\Models\SolitaireGame;
use Illuminate\Contracts\Auth\Authenticatable;

final class SolitaireGamePolicy
{
    public function view(Authenticatable $user, SolitaireGame $game): bool
    {
        return (string) $game->player_id === (string) $user->getAuthIdentifier();
    }

    public function update(Authenticatable $user, SolitaireGame $game): bool
    {
        return $this->view($user, $game) && $game->status === 'active';
    }

    public function restart(Authenticatable $user, SolitaireGame $game): bool
    {
        return $this->view($user, $game);
    }
}
