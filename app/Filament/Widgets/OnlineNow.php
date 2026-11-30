<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Admin\Access;
use App\Admin\Presence;
use App\Models\User;
use Filament\Widgets\Widget;

/**
 * Who is using the app at this moment, live from the Reverb presence channel. The channel
 * only carries account numbers; the names come from names(), for those allowed to see them.
 */
final class OnlineNow extends Widget
{
    /** The most people listed by name; beyond that, only the count. */
    public const int MAX_NAMES = 50;

    protected static ?int $sort = 2;

    protected string $view = 'filament.widgets.online-now';

    public static function canView(): bool
    {
        return auth()->user()?->can(Access::METRICS) ?? false;
    }

    /**
     * The people with these account numbers, for the list.
     *
     * @param  list<mixed>  $ids
     * @return list<array{id: int, name: string, email: string}>
     */
    public function names(array $ids): array
    {
        abort_unless(self::canView(), 403);
        $ids = array_slice(array_values(array_filter($ids, is_int(...))), 0, self::MAX_NAMES);

        return array_values(User::query()->whereKey($ids)->orderBy('name')->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
            ->all());
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['live' => Presence::enabled(), 'max' => self::MAX_NAMES];
    }
}
