<?php

namespace App\Filament\Resources\WhatsappTemplates;

use App\Filament\Resources\WhatsappTemplates\Pages\EditWhatsappTemplate;
use App\Filament\Resources\WhatsappTemplates\Pages\ListWhatsappTemplates;
use App\Models\WhatsappTemplate;
use App\Services\Whatsapp\MessageTemplates;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Admin hanya mengubah isi pesan; kunci template ditentukan sistem (dipakai kode). */
class WhatsappTemplateResource extends Resource
{
    protected static ?string $model = WhatsappTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Template pesan';

    protected static ?string $modelLabel = 'Template';

    protected static ?string $pluralModelLabel = 'Template pesan';

    public static function canCreate(): bool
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

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')->label('Kejadian')->disabled()->dehydrated(false)
                ->formatStateUsing(fn (?string $state) => MessageTemplates::LABELS[$state] ?? $state),
            Textarea::make('message')->label('Isi pesan')->required()->rows(7)->maxLength(1000)
                ->helperText('Variabel yang bisa dipakai: {kode} {nama} {total} {jadwal} {kursi} {link_cek} {alasan}'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Kejadian')
                    ->formatStateUsing(fn (string $state) => MessageTemplates::LABELS[$state] ?? $state),
                TextColumn::make('message')->label('Isi pesan')->limit(90)->wrap(),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWhatsappTemplates::route('/'),
            'edit' => EditWhatsappTemplate::route('/{record}/edit'),
        ];
    }
}
