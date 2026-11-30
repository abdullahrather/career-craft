<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Who is using the app right now, for "Online now" in the admin panel. Members of a presence
// channel see each other's details, so it carries only the account number: names are looked
// up by the panel, for those allowed to see them.
Broadcast::channel('online', fn (User $user): array => ['id' => $user->id]);

// Each person's own notifications, which the admin panel listens to once it is connected.
Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id): bool => $user->id === $id);
