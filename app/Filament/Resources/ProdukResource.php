<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukResource\Pages;
use App\Models\Produk;
use App\Models\Kategori;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Forms\Form;

class ProdukResource extends Resource
{
    protected static ?string $model = Produk::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Produk';
    protected static ?string $pluralModelLabel = 'Daftar Produk';
    protected static bool $isLazy = false; // 🚀 Penting agar relasi tidak lazy load

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('kategori_id')
                ->label('Kategori')
                ->relationship('kategori', 'nama')
                ->preload() // 🚀 langsung load data kategori tanpa delay
                ->searchable()
                ->placeholder('Pilih kategori atau biarkan kosong')
                ->default(null),

            Forms\Components\TextInput::make('nama')
                ->label('Nama Produk')
                ->required()
                ->maxLength(100),

            Forms\Components\Textarea::make('deskripsi')
                ->label('Deskripsi Produk')
                ->rows(3)
                ->maxLength(1000),

            Forms\Components\TextInput::make('harga')
                ->label('Harga (Rp)')
                ->numeric()
                ->prefix('Rp')
                ->required(),

            Forms\Components\TextInput::make('stok')
                ->label('Stok')
                ->numeric()
                ->default(0),

            Forms\Components\FileUpload::make('gambar')
                ->label('Gambar Produk')
                ->image()
                ->directory('produk')
                ->visibility('public')
                ->maxSize(2048),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('gambar')
                    ->label('Gambar')
                    ->square(),

                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('kategori.nama')
                    ->label('Kategori')
                    ->placeholder('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga')
                    ->label('Harga')
                    ->money('IDR', true)
                    ->sortable(),

                Tables\Columns\TextColumn::make('stok')
                    ->label('Stok')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y, H:i'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProduks::route('/'),
            'create' => Pages\CreateProduk::route('/create'),
            'edit' => Pages\EditProduk::route('/{record}/edit'),
        ];
    }
}
