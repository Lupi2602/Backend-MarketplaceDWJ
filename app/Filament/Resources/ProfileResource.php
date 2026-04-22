<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProfileResource\Pages;
use App\Models\Profile;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Profil Website';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Forms\Components\Select::make('tipe')
                    ->required()
                    ->options([
                        'story' => 'Our Story',
                        'mission' => 'Our Mission',
                    ])
                    ->label('Jenis Konten'),

                Forms\Components\TextInput::make('judul')
                    ->required()
                    ->label('Judul'),

                Forms\Components\RichEditor::make('isi')
                    ->toolbarButtons(['bold','italic','strike','bulletList','orderedList','link','undo','redo'])
                    ->required()
                    ->label('Isi Konten'),

                Forms\Components\FileUpload::make('gambar')
                    ->image()
                    ->directory('profil')
                    ->label('Gambar'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('tipe')
                    ->label('Tipe')
                    ->formatStateUsing(fn($state) => $state === 'story' ? 'Story' : 'Mission'),

                Tables\Columns\TextColumn::make('judul')->searchable(),

                Tables\Columns\ImageColumn::make('gambar')->square(),

                Tables\Columns\TextColumn::make('updated_at')->dateTime()->label('Diperbarui'),
            ])
            ->defaultSort('id')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    // Batasi hanya boleh membuat 2 record
    public static function canCreate(): bool
    {
        return Profile::count() < 2;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfiles::route('/'),
            'create' => Pages\CreateProfile::route('/create'),
            'edit' => Pages\EditProfile::route('/{record}/edit'),
        ];
    }
}
