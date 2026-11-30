<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets\Pages;

use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Models\SupportTicket;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** A ticket's messages, and answering it, giving it to someone on the team and closing it. */
final class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label(__('Reply'))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->schema([Textarea::make('body')->label(__('Message'))->required()->maxLength(SupportTicket::BODY_MAX)->rows(8)])
                ->modalSubmitActionLabel(__('Send'))
                ->action(function (array $data): void {
                    $this->ticket()->reply($this->member(), is_string($data['body'] ?? null) ? trim($data['body']) : '');
                    $this->refreshTicket();
                    Notification::make()->title(__('Sent. :name gets it by email.', ['name' => $this->ticket()->user->name]))->success()->send();
                }),
            Action::make('assign')
                ->label(__('Assign'))
                ->icon(Heroicon::OutlinedUserPlus)
                ->color('gray')
                ->schema([
                    Select::make('assignee_id')->label(__('Assigned to'))
                        ->options(fn (): array => SupportTicket::team()->orderBy('name')->pluck('name', 'id')->all())
                        ->placeholder(__('Nobody'))
                        ->default(fn (): int => $this->ticket()->assignee_id ?? $this->member()->id),
                ])
                ->action(function (array $data): void {
                    $id = is_numeric($data['assignee_id'] ?? null) ? (int) $data['assignee_id'] : null;
                    $this->ticket()->assignTo($id !== null ? User::query()->findOrFail($id) : null);
                    $this->refreshTicket();
                }),
            Action::make('close')
                ->label(__('Close'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->ticket()->status !== SupportTicket::CLOSED)
                ->action(function (): void {
                    $this->ticket()->changeStatus(SupportTicket::CLOSED);
                    $this->refreshTicket();
                }),
            Action::make('reopen')
                ->label(__('Open again'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => $this->ticket()->status === SupportTicket::CLOSED)
                ->action(function (): void {
                    $this->ticket()->changeStatus(SupportTicket::OPEN);
                    $this->refreshTicket();
                }),
        ];
    }

    private function ticket(): SupportTicket
    {
        $record = $this->getRecord();
        abort_unless($record instanceof SupportTicket, 404);

        return $record;
    }

    private function member(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** Shows the new message, status or assignee. */
    private function refreshTicket(): void
    {
        $this->ticket()->refresh();
        $this->ticket()->unsetRelations();
    }
}
