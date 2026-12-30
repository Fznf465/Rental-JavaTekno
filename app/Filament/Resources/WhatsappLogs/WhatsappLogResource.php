<?php

namespace App\Filament\Resources\WhatsappLogs;

use App\Filament\Resources\WhatsappLogs\Pages\ListWhatsappLogs;
use App\Jobs\SendWhatsappMessage;
use App\Models\WhatsappLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Riwayat pesan WhatsApp: hanya dibaca, dengan tombol kirim ulang untuk yang gagal. */
class WhatsappLogResource extends Resource
{
    protected static ?string $model = WhatsappLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Riwayat pesan';

    protected static ?string $modelLabel = 'Pesan';

    protected static ?string $pluralModelLabel = 'Riwayat pesan';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('booking');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('booking.booking_code')->label('Kode booking')->placeholder('-')->searchable(),
                TextColumn::make('phone')->label('Nomor')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => ['queued' => 'Antre', 'sent' => 'Terkirim', 'failed' => 'Gagal'][$state] ?? $state)
                    ->color(fn (string $state) => ['queued' => 'warning', 'sent' => 'success', 'failed' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('message')->label('Pesan')->limit(70)->tooltip(fn (WhatsappLog $record) => $record->message)->wrap(),
                TextColumn::make('response')->label('Respons')->limit(50)->placeholder('-')->tooltip(fn (WhatsappLog $record) => $record->response),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')
                    ->options(['queued' => 'Antre', 'sent' => 'Terkirim', 'failed' => 'Gagal']),
            ])
            ->recordActions([
                Action::make('resend')
                    ->label('Kirim ulang')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn (WhatsappLog $record) => $record->status === 'failed')
                    ->action(function (WhatsappLog $record) {
                        $record->update(['status' => 'queued', 'response' => null]);
                        SendWhatsappMessage::dispatch($record->id);

                        Notification::make()->title('Pesan dikirim ulang.')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListWhatsappLogs::route('/')];
    }
}
