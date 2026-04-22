<?php

namespace App\Filament\Resources\PesananResource\RelationManagers;

use Filament\Tables;
use Filament\Resources\RelationManagers\RelationManager;

class DetailPesananRelationManager extends RelationManager
{
    protected static string $relationship = 'detail';

    protected static ?string $title = 'Detail Pesanan';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.nama')
                    ->label('Produk'),

                Tables\Columns\TextColumn::make('qty')
                    ->label('Jumlah'),

                Tables\Columns\TextColumn::make('harga')
                    ->money('idr'),

                Tables\Columns\TextColumn::make('subtotal')
                    ->money('idr'),
            ])
            ->headerActions([])
            ->actions([])      
            ->bulkActions([]);
    }
}
