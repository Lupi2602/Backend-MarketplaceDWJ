<?php

namespace App\Filament\Resources\PesananResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class PengirimanRelationManager extends RelationManager
{
    protected static string $relationship = 'pengiriman';

    protected static ?string $title = 'Informasi Pengiriman';

    // ❌ Pengiriman tidak dibuat manual (selalu dibuat saat checkout)
    protected function canCreate(): bool
    {
        return false;
    }

    /**
     * FORM (ADMIN EDIT DETAIL PENGIRIMAN)
     */
    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Metode Pengiriman')
                ->schema([
                    Forms\Components\Select::make('metode_pengiriman')
                        ->label('Metode Pengiriman')
                        ->options([
                            'antar_toko' => 'Diantar Toko',
                            'ekspedisi' => 'Ekspedisi',
                        ])
                        ->disabled()
                        ->dehydrated(false),
                ]),

            Forms\Components\Section::make('Detail Pengiriman')
                ->schema([
                    // ONGKIR — WAJIB UNTUK SEMUA METODE
                    Forms\Components\TextInput::make('ongkir')
                        ->label('Ongkos Kirim')
                        ->numeric()
                        ->prefix('Rp')
                        ->required()
                        ->helperText('Wajib diisi sebelum customer bisa melakukan pembayaran'),

                    // KURIR — HANYA EKSPEDISI
                    Forms\Components\TextInput::make('kurir')
                        ->label('Kurir / Ekspedisi')
                        ->placeholder('Contoh: JNE, J&T, SiCepat')
                        ->visible(
                            fn($record) =>
                            $record?->metode_pengiriman === 'ekspedisi'
                        ),

                    // RESI — HANYA EKSPEDISI
                    Forms\Components\TextInput::make('nomor_resi')
                        ->label('Nomor Resi')
                        ->placeholder('Contoh: JNE123456789')
                        ->visible(
                            fn($record) =>
                            $record?->metode_pengiriman === 'ekspedisi'
                        ),

                    Forms\Components\Select::make('status_pengiriman')
                        ->label('Status Pengiriman')
                        ->options([
                            'waiting' => 'Menunggu',
                            'shipped' => 'Dikirim',
                            'delivered' => 'Selesai',
                        ])
                        ->required(),
                ]),
        ]);
    }

    /**
     * TABLE (ADMIN LIHAT CEPAT TANPA KLIK DETAIL)
     */
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                // METODE PENGIRIMAN (PALING PENTING)
                Tables\Columns\BadgeColumn::make('metode_pengiriman')
                    ->label('Metode')
                    ->colors([
                        'success' => 'antar_toko',
                        'info' => 'ekspedisi',
                    ])
                    ->icons([
                        'heroicon-o-building-storefront' => 'antar_toko',
                        'heroicon-o-truck' => 'ekspedisi',
                    ])
                    ->formatStateUsing(fn($state) => match ($state) {
                        'antar_toko' => 'Diantar Toko',
                        'ekspedisi' => 'Ekspedisi',
                        default => '-',
                    }),

                Tables\Columns\TextColumn::make('ongkir')
                    ->label('Ongkir')
                    ->money('idr')
                    ->placeholder('Belum diset'),

                Tables\Columns\TextColumn::make('kurir')
                    ->label('Kurir')
                    ->placeholder('-')
                    ->visible(
                        fn($record) =>
                        $record?->metode_pengiriman == 'ekspedisi'
                    ),

                Tables\Columns\TextColumn::make('nomor_resi')
                    ->label('Nomor Resi')
                    ->placeholder('-')
                    ->visible(
                        fn($record) =>
                        $record?->metode_pengiriman === 'ekspedisi'
                    ),

                Tables\Columns\BadgeColumn::make('status_pengiriman')
                    ->label('Status')
                    ->colors([
                        'warning' => 'waiting',
                        'info' => 'shipped',
                        'success' => 'delivered',
                    ])
                    ->formatStateUsing(fn($state) => match ($state) {
                        'waiting' => 'Menunggu',
                        'shipped' => 'Dikirim',
                        'delivered' => 'Selesai',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i'),
            ])
            ->actions([
                // INPUT RESI — HANYA UNTUK EKSPEDISI
                Tables\Actions\Action::make('input_resi')
                    ->label('Input Resi')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('success')
                    ->visible(
                        fn($record) =>
                        $record?->metode_pengiriman === 'ekspedisi'
                        && empty($record?->nomor_resi)
                    )

                    ->form([
                        Forms\Components\TextInput::make('kurir')
                            ->label('Kurir / Ekspedisi')
                            ->required(),

                        Forms\Components\TextInput::make('nomor_resi')
                            ->label('Nomor Resi')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'kurir' => $data['kurir'],
                            'nomor_resi' => $data['nomor_resi'],
                            'status_pengiriman' => 'shipped',
                        ]);

                        $record->pesanan->update([
                            'status' => 'dikirim',
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Resi berhasil diinput')
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada data pengiriman')
            ->emptyStateDescription('Data pengiriman dibuat otomatis saat checkout.')
            ->emptyStateIcon('heroicon-o-truck');
    }
}
